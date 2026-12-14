$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot

$changes = git status --porcelain
if ($LASTEXITCODE -ne 0) {
    throw 'Git status failed. Check that this folder is the Valimex repository.'
}

if (-not $changes) {
    Write-Host 'No changes to publish.' -ForegroundColor Yellow
    exit 0
}

git add -A
if ($LASTEXITCODE -ne 0) {
    throw 'Could not stage the changes.'
}

$message = 'Update site ' + (Get-Date -Format 'yyyy-MM-dd HH:mm')
git commit -m $message
if ($LASTEXITCODE -ne 0) {
    throw 'Commit failed. Check the Git output above.'
}

git push
if ($LASTEXITCODE -ne 0) {
    throw 'Push failed. The commit is saved locally; fix the GitHub connection and run this script again.'
}

Write-Host 'Pushed to GitHub. Hostinger will deploy the changes automatically.' -ForegroundColor Green
