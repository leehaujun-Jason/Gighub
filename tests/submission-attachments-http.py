"""Run against the opt-in loopback fixture router. No requests to normal Apache."""
from http.client import HTTPConnection
from io import BytesIO
from urllib.parse import urlencode
from zipfile import ZipFile
import json
import os
from pathlib import Path
import re
import subprocess
import sys
from tempfile import TemporaryFile

MIB = 1024 * 1024
BOUNDARY = "gighub-synthetic-multipart"
MILESTONE = "/freelancer/milestones/submit"
FINAL = "/freelancer/jobs/final-submit"
DOWNLOAD = "/submissions/attachment"


class Fixture:
    cookie = ""

    def request(self, route, method="GET", data=None, params=None, files=None, incomplete=False):
        headers = {"Cookie": self.cookie}
        body = None
        if files is not None:
            parts = []
            for key, value in data.items():
                parts.append(f'--{BOUNDARY}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
            for name, content in files:
                parts.extend([
                    f'--{BOUNDARY}\r\nContent-Disposition: form-data; name="attachments[]"; filename="{name}"\r\nContent-Type: application/octet-stream\r\n\r\n'.encode(),
                    content, b"\r\n",
                ])
            if not incomplete:
                parts.append(f"--{BOUNDARY}--\r\n".encode())
            body = b"".join(parts)
            headers["Content-Type"] = f"multipart/form-data; boundary={BOUNDARY}"
        elif data is not None:
            body = urlencode(data).encode()
            headers["Content-Type"] = "application/x-www-form-urlencoded"
        query = urlencode({"route": route, **(params or {})})
        if "--cgi" in sys.argv:
            return self.cgi(method, query, headers, body or b"")
        connection = HTTPConnection("127.0.0.1", 18748, timeout=30)
        try:
            connection.request(method, "/?" + query, body, headers)
            response = connection.getresponse()
            if response.getheader("Set-Cookie"):
                self.cookie = response.getheader("Set-Cookie").split(";", 1)[0]
            return response.status, response.read(), dict(response.getheaders())
        finally:
            connection.close()

    def cgi(self, method, query, headers, body):
        storage = Path(os.environ["GIGHUB_SUBMISSION_TEST_STORAGE"]).resolve(strict=True)
        scratch = Path(os.environ["GIGHUB_SUBMISSION_TEST_SESSIONS"]).resolve(strict=True)
        script = Path(__file__).with_name("submission-attachment-http-fixture.php").resolve(strict=True)
        env = {
            "SystemRoot": os.environ["SystemRoot"], "TEMP": str(scratch),
            "GIGHUB_SUBMISSION_TEST_STORAGE": str(storage), "GIGHUB_SUBMISSION_ATTACHMENT_TEST": "1",
            "GIGHUB_SUBMISSION_TEST_CGI": "1", "REMOTE_ADDR": "127.0.0.1", "REDIRECT_STATUS": "1",
            "REQUEST_METHOD": method, "REQUEST_URI": "/?" + query, "QUERY_STRING": query,
            "SCRIPT_FILENAME": str(script), "SCRIPT_NAME": "/fixture.php",
            "CONTENT_TYPE": headers.get("Content-Type", ""), "CONTENT_LENGTH": str(len(body)),
            "HTTP_COOKIE": self.cookie, "DOCUMENT_ROOT": str(script.parent.parent / "public"),
        }
        args = ["C:/xampp/php/php-cgi.exe", "-c", "C:/xampp/php/php.ini"]
        for setting in ["upload_max_filesize=55M", "post_max_size=128M", "max_file_uploads=20",
                        "display_errors=0", f"session.save_path={scratch}", f"upload_tmp_dir={scratch}"]:
            args.extend(["-d", setting])
        with TemporaryFile() as stream:
            stream.write(body)
            stream.seek(0)
            result = subprocess.run(args, stdin=stream, capture_output=True, env=env, timeout=45, check=True)
        raw_headers, payload = result.stdout.split(b"\r\n\r\n", 1)
        response_headers = dict(line.decode("latin1").split(": ", 1) for line in raw_headers.split(b"\r\n"))
        if "Set-Cookie" in response_headers:
            self.cookie = response_headers["Set-Cookie"].split(";", 1)[0]
        return int(response_headers.get("Status", "200").split()[0]), payload, response_headers

    def form(self, route=MILESTONE):
        ids = {"job_id": 2} if route == FINAL else {"job_id": 1, "milestone_id": 1}
        status, body, _ = self.request(route, params=ids)
        assert status == 200, (route, status)
        assert b'multiple' in body and b'multipart/form-data' in body
        submission_form = body.split(b'action="?route=' + route.encode() + b'"', 1)[1].split(b"</form>", 1)[0]
        token = re.search(rb'name="csrf_token" value="([0-9a-f]{64})"', submission_form)[1].decode()
        return {**ids, "csrf_token": token, "notes": "Synthetic submission description",
                "deliverable_url": "https://example.invalid/deliverable"}, body

    def state(self):
        return json.loads(self.request("/test-state")[1])


count = 0


def check(condition, name):
    global count
    assert condition, name
    count += 1
    print("PASS", name, flush=True)


def rejection(files, expected, status=303, route=MILESTONE, **params):
    fixture = Fixture()
    data, _ = fixture.form(route)
    before = fixture.state()
    code, _, _ = fixture.request(route, "POST", data, params, files)
    after = fixture.state()
    check(code == status and expected in str(after["error"])
          and after["attachments"] == before["attachments"]
          and after["disk_files"] == before["disk_files"]
          and after["submissions"] == before["submissions"], f"atomic rejection: {expected or status}")


text = b"Synthetic deliverable with plain text.\n"
zip_buffer = BytesIO()
with ZipFile(zip_buffer, "w") as archive:
    archive.writestr("Documentation.txt", text)
zip_bytes = zip_buffer.getvalue()
rejection([("empty.txt", b"")], "empty")
rejection([("spoof.pdf", text)], "contents do not match")
rejection([("broken.zip", b"PK\x03\x04broken")], "contents do not match")
rejection([("unsafe.php", text)], "unsupported")
rejection([("one.txt", text)] * 6, "maximum of 5")
rejection([("broken.txt", b"\x00\xff\x01")], "contents do not match")
rejection([("one.txt", text), ("two.txt", text)], "", status=503, fail_second="1")
rejection([("one.txt", text)], "", status=503, bad_storage="1")

fixture = Fixture()
form, _ = fixture.form()
before = fixture.state()
code, _, _ = fixture.request(MILESTONE, "POST", form, files=[("one.txt", text), ("partial.txt", text)], incomplete=True)
after = fixture.state()
check(code == 303 and "completely" in str(after["error"]) and after["attachments"] == 0
      and after["disk_files"] == before["disk_files"] and after["submissions"] == [], "partial upload rolls back entire request")
check(fixture.request(MILESTONE, "POST", dict(form, csrf_token="invalid"), files=[("note.txt", text)])[0] == 403
      and fixture.state()["attachments"] == 0, "CSRF rejects attachment request")
check(fixture.request(MILESTONE, "POST", dict(form, notes=""), files=[("note.txt", text)])[0] == 303
      and "required" in fixture.state()["error"]["notes"], "existing mandatory description preserved")
check(fixture.request(MILESTONE, "POST", form, files=[("Source_Code.zip", zip_bytes)])[0] == 303, "single milestone ZIP")
state = fixture.state()
check(state["milestone"] == "submitted" and state["submissions"][0]["status"] == "submitted"
      and state["attachments"] == 1, "upload creates a pending milestone review")
check(fixture.request(MILESTONE, "POST", form, files=[("Source_Code.zip", zip_bytes)])[0] == 403
      and fixture.state()["attachments"] == 1, "replay does not duplicate attachment")
params = {"job_id": 1, "submission_id": 1, "id": 1}
for viewer in (11, 12):
    status, body, headers = fixture.request(DOWNLOAD, params={**params, "viewer": viewer})
    check(status == 200 and body == zip_bytes and headers["Content-Type"] == "application/octet-stream"
          and headers["Content-Disposition"].startswith("attachment;"), f"authorized download for fixture role {viewer}")
for viewer, status in [(13, 404), (14, 404), ("anonymous", 303)]:
    check(fixture.request(DOWNLOAD, params={**params, "viewer": viewer})[0] == status, f"unrelated or anonymous download {viewer}")
check(fixture.request(DOWNLOAD, params=dict(params, job_id=2))[0] == 404, "cross-project download rejected")
check(fixture.request(DOWNLOAD, params=dict(params, submission_id=2))[0] == 404, "cross-attempt download rejected")
check(fixture.request(DOWNLOAD, params=dict(params, id="../1"))[0] == 404, "non-numeric download identifier rejected")
check(fixture.request("/private/Source_Code.zip")[0] == 404, "fixture exposes no storage route")

decision = {"job_id": 1, "milestone_id": 1, "submission_id": 1, "feedback": "Please revise the prototype.",
            "csrf_token": state["revision_token"]}
check(fixture.request("/client/milestones/request-revision", "POST", decision, {"viewer": 12})[0] == 303
      and fixture.state()["milestone"] == "revisions_requested", "revision preserves workflow")
form, history = fixture.form()
check(b"Source_Code.zip" in history, "original attachment displayed in revision history")
check(fixture.request(MILESTONE, "POST", form, files=[("Source_Code.zip", zip_bytes), ("Source_Code.zip", zip_bytes)])[0] == 303
      and fixture.state()["attachments"] == 3, "resubmission keeps original and accepts duplicate filenames")
check(fixture.request(DOWNLOAD, params=params)[1] == zip_bytes, "historical attachment still downloadable")
check(fixture.request(DOWNLOAD, params=dict(params, id=2))[0] == 404, "new revision attachment cannot download under old attempt")

form, _ = fixture.form(FINAL)
check(fixture.request(FINAL, "POST", form, files=[(f"{i}.txt", text) for i in range(5)])[0] == 303, "five-file final submission")
state = fixture.state()
check(state["final_job"] == "under_review" and state["submissions"][-1]["submission_type"] == "final"
      and state["attachments"] == 8, "final submission awaits review")

if "--large-http" in sys.argv:
    large = (b"A" * 1023 + b"\n") * (50 * 1024)
    rejection([("51.txt", large + b".")], "50 MB individual")
    rejection([("50a.txt", large), ("50b.txt", large), ("extra.txt", b"x")], "100 MB")
    boundary = Fixture()
    form, _ = boundary.form()
    check(boundary.request(MILESTONE, "POST", form, files=[("50a.txt", large), ("50b.txt", large)])[0] == 303
          and boundary.state()["attachments"] == 2, "exact 50 MB per file and 100 MB combined accepted")
    rejection([("50a.txt", large), ("50b.txt", large), ("huge.txt", b"x" * (29 * MIB))], "", status=413)
if "--small-post-limit" in sys.argv:
    # Use with post_max_size=16K and upload_max_filesize=55M on the isolated server.
    rejection([("too-large.txt", b"x" * 16384)], "", status=413)
print(f"PASS: {count} isolated multipart HTTP and workflow checks.")
