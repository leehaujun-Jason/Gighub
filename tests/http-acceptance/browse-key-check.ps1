param([Parameter(Mandatory=$true)][ValidatePattern('^accept-[0-9a-f]{16}$')][string]$Run)
$ErrorActionPreference='Stop'
try {
 $base='C:\MariaDB_Recovery\GigHub_Clean_Test\http-acceptance'
 $dir=Join-Path $base $Run
 $key=Join-Path $dir 'stop.key'
 $sid=[Security.Principal.WindowsIdentity]::GetCurrent().User.Value
 $allowed=@($sid,'S-1-5-18','S-1-5-32-544')
 $item=Get-Item -LiteralPath $key -Force
 if($item.PSIsContainer -or $item.Length -ne 64){throw 'Key type'}
 $path=$key
 while($path){$i=Get-Item -LiteralPath $path -Force;if(($i.Attributes -band [IO.FileAttributes]::ReparsePoint) -ne 0){throw 'Reparse point'};$path=Split-Path $path -Parent}
 foreach($path in @($dir,$key)){
  $acl=Get-Acl -LiteralPath $path
  if($acl.Owner -and $acl.GetOwner([Security.Principal.SecurityIdentifier]).Value -notin $allowed){throw 'Owner'}
  foreach($rule in $acl.Access){$id=$rule.IdentityReference.Translate([Security.Principal.SecurityIdentifier]).Value;if($rule.AccessControlType -eq 'Allow' -and $id -notin $allowed){throw 'ACL'}}
 }
 'PASS'
} catch { 'FAIL'; exit 1 }
