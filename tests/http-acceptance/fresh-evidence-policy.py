"""Offline policy only. This module cannot connect, grant, revoke or clean fixtures."""
import re
import secrets

EXPECTED_TABLES = frozenset(('users','freelancer_profiles','client_profiles','email_verification_tokens','skills','user_skills','jobs','job_skills','bids','milestones','work_submissions','uploaded_files','wallets','wallet_entries','escrows','chat_messages','notifications','disputes','cancellation_requests','reviews'))
GRANT_GROUPS = frozenset(('USER_PRIVILEGES','SCHEMA_PRIVILEGES','TABLE_PRIVILEGES','COLUMN_PRIVILEGES'))

def new_run():
    return 'accept-' + secrets.token_hex(8)

def validate_baseline(data):
    if not isinstance(data, dict) or data.get('database') != 'gighub_schema_test' or data.get('host') != '127.0.0.1' or data.get('port') != 3309:
        raise ValueError('Unverified database identity')
    counts = data.get('counts'); grants = data.get('grants')
    if not isinstance(counts, dict) or set(counts) != EXPECTED_TABLES or any(type(v) is not int or v < 0 for v in counts.values()):
        raise ValueError('Incomplete table baseline')
    if not isinstance(grants, dict) or set(grants) != GRANT_GROUPS or any(not isinstance(v, list) for v in grants.values()):
        raise ValueError('Incomplete privilege baseline')
    expected = {
        'USER_PRIVILEGES': {'PRIVILEGE_TYPE','IS_GRANTABLE'},
        'SCHEMA_PRIVILEGES': {'TABLE_SCHEMA','PRIVILEGE_TYPE','IS_GRANTABLE'},
        'TABLE_PRIVILEGES': {'TABLE_SCHEMA','TABLE_NAME','PRIVILEGE_TYPE','IS_GRANTABLE'},
        'COLUMN_PRIVILEGES': {'TABLE_SCHEMA','TABLE_NAME','COLUMN_NAME','PRIVILEGE_TYPE','IS_GRANTABLE'},
    }
    for group, rows in grants.items():
        for row in rows:
            if not isinstance(row, dict) or set(row) != expected[group] or any(not isinstance(v, str) or not v for v in row.values()) or row['IS_GRANTABLE'] not in ('YES','NO'):
                raise ValueError('Invalid privilege baseline')
    return data

def compare(before, after):
    validate_baseline(before); validate_baseline(after)
    return {'table_counts_match': before['counts'] == after['counts'], 'grants_match': before['grants'] == after['grants']}

def status(before, after, cleanup_confirmed):
    try:
        result = compare(before, after)
    except (ValueError, TypeError):
        return 'BLOCKED: missing or invalid evidence; manual review required'
    if cleanup_confirmed is not True or not all(result.values()):
        return 'BLOCKED: cleanup or restoration not proven; manual review required'
    return 'PASS'
