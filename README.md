# MultiFlexi Czech Data Box Credential Prototype

![multiflexi-datovka](multiflexi-datovka.svg?raw=true)

![MIT License](https://img.shields.io/badge/License-MIT-yellow.svg)

This repository contains the credential prototype for connecting MultiFlexi to
the Czech Data Box (datová schránka / ISDS) information system, via the
[`dfridrich/czech-data-box`](https://github.com/VitexSoftware/php-dfridrich-czech-data-box)
library (packaged for Debian as `php-dfridrich-czech-data-box`).

## Packages

| Package | Contents |
|---|---|
| `multiflexi-datovka` | Credential prototype JSON, SVG logo, `CredentialProtoType\Datovka` PHP class |
| `multiflexi-datovka-ui` | `Ui\CredentialType\Datovka` PHP class — web form with live connection test |

## Fields

| Keyword | Type | Required | Description |
|---|---|---|---|
| `LOGIN` | string | one of Login/Password or Certificate File/Password | Data box login name |
| `PASSWORD` | password | one of Login/Password or Certificate File/Password | Data box password, or certificate passphrase when `CERT_FILE` is set |
| `CERT_FILE` | string | one of Login/Password or Certificate File/Password | Path to a PEM client certificate + key for certificate-based login |
| `PRODUCTION` | bool | no (default `false`) | `true` = `mojedatovaschranka.cz` (live), `false` = `czebox.cz` (test) |
| `DATABOX_ID` | string | no | Optional: verify credentials authenticate as this data box ID |

Exactly one authentication mode must be configured: `LOGIN` + `PASSWORD`, or
`CERT_FILE` + `PASSWORD` (as the certificate passphrase).

## Availability Check

`checkAvailability()` calls `getSimpleApi()->getDataBoxInfo()` — the same
low-cost, read-only "who am I" call the ISDS API exposes — and classifies the
result:

- Missing/unreadable credentials → `Misconfigured`
- Authentication rejected by ISDS → `Misconfigured`
- Network/SOAP transport failure → `Unavailable` (retryable)
- Success, but `DATABOX_ID` doesn't match the returned box → `Misconfigured`
- Success → `Available`, with the data box ID and owner name in `details`

The underlying library has no built-in timeout, so the check bounds
`default_socket_timeout` itself around the SOAP call.

## Installation

```sh
apt install multiflexi-datovka          # core fields + JSON prototype
apt install multiflexi-datovka-ui       # web form with connection check
```

The postinst script registers the prototype automatically:

```sh
multiflexi-cli credential-prototype:import-json \
  --file /usr/lib/multiflexi-datovka/multiflexi/datovka.credprototype.json
```

## License

This project is licensed under the MIT License. See the [LICENSE](./LICENSE) file for details.

## Author

Vítězslav Dvořák <info@vitexsoftware.cz>

For more information, visit [https://multiflexi.eu/](https://multiflexi.eu/)
