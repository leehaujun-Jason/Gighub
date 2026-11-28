"""Pure offline checks: no files created, no server and no database."""
import importlib.util
from pathlib import Path

path = Path(__file__).with_name('fresh-evidence-policy.py')
spec = importlib.util.spec_from_file_location('fresh_evidence_policy', path)
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)
checks = 0
def check(value):
    global checks
    if not value: raise AssertionError('fresh evidence safety check failed')
    checks += 1
runs = {module.new_run() for _ in range(100)}
check(len(runs) == 100 and all(len(v) == 23 and v.startswith('accept-') for v in runs))
baseline = {'database':'gighub_schema_test','host':'127.0.0.1','port':3309,
            'counts':{v:0 for v in module.EXPECTED_TABLES}, 'grants':{v:[] for v in module.GRANT_GROUPS}}
check(module.status(baseline, baseline, True) == 'PASS')
check(module.status(baseline, baseline, False).startswith('BLOCKED'))
check(module.status(baseline, None, True).startswith('BLOCKED'))
for field, value in [('database','gighub_dev'),('host','localhost'),('port',3306),('counts',{}),('grants',{})]:
    check(module.status(baseline, dict(baseline, **{field:value}), True).startswith('BLOCKED'))
changed = dict(baseline, grants={**baseline['grants'],'TABLE_PRIVILEGES':[{'PRIVILEGE_TYPE':'DELETE'}]})
check(module.status(baseline, changed, True).startswith('BLOCKED'))
for row in [None, {}, {'PRIVILEGE_TYPE':'DELETE'}, {'PRIVILEGE_TYPE':'DELETE','IS_GRANTABLE':'maybe'}]:
    malformed = dict(baseline, grants={**baseline['grants'],'USER_PRIVILEGES':[row]})
    check(module.status(malformed, malformed, True).startswith('BLOCKED'))
changed = dict(baseline, counts={**baseline['counts'],'users':1})
check(module.status(baseline, changed, True).startswith('BLOCKED'))
print(f'PASS: {checks} offline evidence-policy checks; no filesystem writes or database access.')
