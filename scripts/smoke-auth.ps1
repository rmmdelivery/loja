param(
    [Parameter(Mandatory = $true)]
    [string]$BaseUrl,

    [Parameter(Mandatory = $true)]
    [string]$Email,

    [Parameter(Mandatory = $true)]
    [string]$Password
)

$ErrorActionPreference = 'Stop'

function Get-CsrfToken {
    param([string]$Html)

    $match = [regex]::Match($Html, 'name="_token"\s+value="([^"]+)"')

    if (-not $match.Success) {
        throw 'Nao foi possivel localizar o token CSRF na tela de login.'
    }

    return $match.Groups[1].Value
}

$normalizedBaseUrl = $BaseUrl.TrimEnd('/')
$loginUrl = "$normalizedBaseUrl/login"
$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession

$loginPage = Invoke-WebRequest -Uri $loginUrl -WebSession $session -UseBasicParsing
$csrfToken = Get-CsrfToken -Html $loginPage.Content

$loginResponse = Invoke-WebRequest `
    -Uri $loginUrl `
    -Method Post `
    -WebSession $session `
    -ContentType 'application/x-www-form-urlencoded' `
    -Body @{
        _token = $csrfToken
        email = $Email
        password = $Password
    } `
    -MaximumRedirection 5 `
    -UseBasicParsing

Write-Output ("[login] {0} -> {1}" -f $loginUrl, [int]$loginResponse.StatusCode)

$targets = @(
    @{ Name = 'dashboard'; Url = "$normalizedBaseUrl/dashboard" },
    @{ Name = 'admin-mercado-pago'; Url = "$normalizedBaseUrl/admin/mercado-pago" },
    @{ Name = 'gerente-dashboard'; Url = "$normalizedBaseUrl/gerente" }
)

foreach ($target in $targets) {
    try {
        $response = Invoke-WebRequest -Uri $target.Url -WebSession $session -MaximumRedirection 5 -UseBasicParsing
        Write-Output ("[{0}] {1} -> {2}" -f $target.Name, $target.Url, [int]$response.StatusCode)
    } catch {
        $statusCode = $_.Exception.Response.StatusCode.value__

        if ($null -eq $statusCode) {
            throw
        }

        Write-Output ("[{0}] {1} -> {2}" -f $target.Name, $target.Url, [int]$statusCode)
    }
}
