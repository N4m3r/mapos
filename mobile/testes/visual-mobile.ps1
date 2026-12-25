$env:Path = "C:\Program Files\nodejs;" + $env:Path
$env:U = "thailer.alfaia@gmail.com"
$env:P = "admin123"
Set-Location $PSScriptRoot
node visual-mobile.mjs https://jj-ferreiras.com.br/mapos
