"""Loopback-only isolated HTTP checks. No development configuration fallback."""
import os, json, re, urllib.request, urllib.parse, urllib.error, http.cookiejar, subprocess
from pathlib import Path

base = "http://127.0.0.1:18745/index.php"
fixture_path = os.environ["GIGHUB_PROGRESSIVE_HTTP_FIXTURE"]
config_path = os.environ["GIGHUB_PROGRESSIVE_TEST_CONFIG"]
sessions_path = Path(os.environ["GIGHUB_PROGRESSIVE_HTTP_SESSIONS"])
fixture = json.loads(Path(fixture_path).read_text())
cfg = json.loads(Path(config_path).read_text())
assert cfg["host"] == "127.0.0.1" and cfg["port"] == 3309
assert cfg["name"] == "gighub_restore_2611190801533c3e"
assert base.startswith("http://127.0.0.1:18745/")
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args): return None
def request(opener, route, data=None, **query):
    url = base + "?" + urllib.parse.urlencode(dict(route=route, **query))
    encoded = urllib.parse.urlencode(data).encode() if data is not None else None
    try:
        with opener.open(urllib.request.Request(url, data=encoded), timeout=15) as r:
            return r.status, r.read().decode(), dict(r.headers)
    except urllib.error.HTTPError as r:
        return r.code, r.read().decode(), dict(r.headers)
def login(label):
    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(NoRedirect(), urllib.request.HTTPCookieProcessor(jar))
    status, body, _ = request(op, "/login")
    assert status == 200
    token = re.search(r'name="csrf_token" value="([^"]+)"', body).group(1)
    status, _, _ = request(op, "/login", dict(fixture["accounts"][label], csrf_token=token))
    assert status == 303, f"isolated login failed: {label} {status}"
    return op, jar
def token(jar, purpose):
    # Read only this synthetic session's real generated token when a forbidden/stale form is absent.
    sid = next(c.value for c in jar if c.name == "GHPROGRESSIVE15")
    assert re.fullmatch(r"[A-Za-z0-9,-]+", sid)
    content = (sessions_path / ("sess_" + sid)).read_text()
    return re.search(purpose + r'_csrf\|s:64:"([a-f0-9]{64})"', content).group(1)
def state(job):
    code = """$s=json_decode(file_get_contents(getenv('GIGHUB_PROGRESSIVE_TEST_CONFIG')),true);
if($s['name']!=='gighub_restore_2611190801533c3e'||$s['port']!==3309)exit(2);
$p=new PDO('mysql:host=127.0.0.1;port=3309;dbname='.$s['name'].';charset=utf8mb4',$s['username'],$s['password']);
$q=$p->prepare('SELECT released_amount,refunded_amount,remaining_amount,status FROM escrows WHERE job_id=?');
$q->execute([(int)getenv('GIGHUB_TEST_JOB_ID')]);echo json_encode($q->fetch(PDO::FETCH_ASSOC));"""
    env = dict(os.environ, GIGHUB_TEST_JOB_ID=str(job))
    return json.loads(subprocess.check_output(["C:/xampp/php/php.exe", "-r", code], env=env))
passed = 0
def check(name, condition, actual):
    global passed
    if not condition: raise RuntimeError("FAIL " + name + ": " + actual)
    passed += 1
    print("PASS " + name + ": " + actual)
def payload(x, csrf):
    return dict(job_id=x["j"], milestone_id=x["m"][0], submission_id=x["submission"], csrf_token=csrf)
main = fixture["main"]
client, cj = login("client")
status, page, _ = request(client, "/client/jobs/milestones", job_id=main["j"])
check("HTTP01 owning Client page", status == 200, str(status))
check("UI external confirmation hook rendered", "data-payment-confirm=" in page and "progressive-payments.js" in page, "HTML hooks present")
check("UI escrow breakdown rendered", "Already released" in page and "Remaining escrow" in page, "funded/released/remaining HTML")
before = state(main["j"])
status, _, _ = request(client, "/client/milestones/approve", payload(main, "invalid"))
check("HTTP02 invalid CSRF", status == 403 and state(main["j"]) == before, str(status))
for role in ["freelancer", "admin"]:
    op, jar = login(role)
    status, _, _ = request(op, "/client/milestones/approve", payload(main, "invalid"))
    check("HTTP03 role denial " + role, status == 403 and state(main["j"]) == before, str(status))
other, oj = login("order_client")
request(other, "/client/jobs/milestones", job_id=fixture["order"]["j"])
status, _, _ = request(other, "/client/milestones/approve", payload(main, token(oj, "milestone_review")))
check("HTTP04 unrelated Client denied", status == 303 and state(main["j"]) == before, "303 error redirect; unchanged escrow")
status, _, _ = request(client, "/client/milestones/approve", payload(main, token(cj, "milestone_review")))
check("HTTP05 owner approval", status == 303 and state(main["j"])["released_amount"] == "3.00", "303; RM3.00 released")
after = state(main["j"])
status, _, _ = request(client, "/client/milestones/approve", payload(main, token(cj, "milestone_review")))
check("HTTP06 duplicate approval", status == 303 and state(main["j"]) == after, "303 stale-request redirect; no second payment")
order = fixture["order"]
bad_order = dict(job_id=order["j"], milestone_id=order["m"][1], submission_id=order["submission"], csrf_token=token(oj, "milestone_review"))
before_order = state(order["j"])
status, _, _ = request(other, "/client/milestones/approve", bad_order)
check("HTTP07 out-of-order milestone", status == 303 and state(order["j"]) == before_order, str(status) + "; unchanged escrow")
final_client, fj = login("final_client")
final = fixture["final"]
request(final_client, "/client/jobs/milestones", job_id=final["j"])
before_final = state(final["j"])
status, _, _ = request(final_client, "/client/jobs/final-review/approve", dict(job_id=final["j"], submission_id=final["submission"], csrf_token=token(fj, "final_review")))
check("HTTP08 premature final denied", status in (303,409,503) and state(final["j"]) == before_final, str(status) + "; unchanged escrow")
legacy_client, lj = login("legacy_client")
legacy = fixture["legacy"]
request(legacy_client, "/client/jobs/milestones", job_id=legacy["j"])
status, _, _ = request(legacy_client, "/client/milestones/approve", payload(legacy, token(lj, "milestone_review")))
check("HTTP09 legacy checkpoint no payout", status == 303 and state(legacy["j"])["released_amount"] == "0.00", "303; RM0.00 released")
freelancer, _ = login("freelancer")
status, page, _ = request(freelancer, "/freelancer/jobs/milestones", job_id=main["j"])
check("HTTP10 Freelancer payment view", status == 200 and "3.00" in page and "Progressive escrow payments" in page, str(status))
# Financial HTTP settlements on disposable contracts only.
status, _, _ = request(client, "/jobs/cancellation", dict(job_id=main["j"], reason="Synthetic HTTP mutual cancellation request", csrf_token=token(cj, "cancellation_action")))
check("HTTP11 cancellation request", status == 303, str(status))
status, _, _ = request(freelancer, "/freelancer/jobs/milestones", job_id=main["j"])
# Fetch tokens generated by this synthetic participant's milestone page.
fj_cancel = freelancer.handlers[-1].cookiejar if False else None
# Keep an explicit fresh participant session for the acceptance request.
acceptor, aj = login("freelancer")
request(acceptor, "/freelancer/jobs/milestones", job_id=main["j"])
status, _, _ = request(acceptor, "/jobs/cancellation/respond", dict(job_id=main["j"], action="accept", csrf_token=token(aj, "cancellation_action")))
check("HTTP12 cancellation refunds remainder", status == 303 and state(main["j"])["released_amount"] == "3.00" and state(main["j"])["refunded_amount"] == "7.01", str(status) + "; RM3.00 retained, RM7.01 refunded")
dispute_client, dj = login("dispute_client")
dispute = fixture["dispute"]
request(dispute_client, "/client/jobs/milestones", job_id=dispute["j"])
status, _, _ = request(dispute_client, "/jobs/dispute", dict(job_id=dispute["j"], reason="Synthetic HTTP remaining escrow dispute", csrf_token=token(dj, "dispute_action")))
check("HTTP13 dispute opened", status == 303, str(status))
# Dossier ID is resolved using the restricted isolated database, never from development.
code = """$s=json_decode(file_get_contents(getenv('GIGHUB_PROGRESSIVE_TEST_CONFIG')),true);
if($s['name']!=='gighub_restore_2611190801533c3e')exit(2);
$p=new PDO('mysql:host=127.0.0.1;port=3309;dbname='.$s['name'].';charset=utf8mb4',$s['username'],$s['password']);
$q=$p->prepare('SELECT id FROM disputes WHERE job_id=?');$q->execute([(int)getenv('GIGHUB_TEST_JOB_ID')]);echo $q->fetchColumn();"""
dispute_id = int(subprocess.check_output(["C:/xampp/php/php.exe", "-r", code], env=dict(os.environ, GIGHUB_TEST_JOB_ID=str(dispute["j"]))))
admin, ad = login("admin")
status, page, _ = request(admin, "/admin/disputes/show", id=dispute_id)
check("HTTP14 Admin remaining escrow dossier", status == 200 and "700.00" in page and "Remaining available escrow" in page, str(status))
status, _, _ = request(admin, "/admin/disputes/resolve", dict(dispute_id=dispute_id, decision="refund_client", decision_note="Synthetic HTTP residual-only resolution", csrf_token=token(ad, "admin_decision")))
check("HTTP15 Admin remaining-only refund", status == 303 and state(dispute["j"])["released_amount"] == "300.00" and state(dispute["j"])["refunded_amount"] == "700.00", str(status) + "; RM300 retained, RM700 refunded")
print("RESULT", passed, "HTTP/render checks PASS; visual layout NOT TESTED")

