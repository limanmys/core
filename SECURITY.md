# Security Policy

Liman MYS is used to manage servers inside trusted networks, so we treat
security reports with the highest priority. Thank you for helping keep Liman
and its users safe.

## Supported versions

Security fixes are released for the latest minor release of Liman MYS. This
repository is a component of Liman MYS; its supported version is the one
shipped with the latest Liman release.

| Version | Supported |
| ------- | --------- |
| 2.3.x (latest) | Yes |
| < 2.3   | No — please upgrade |

## Reporting a vulnerability

**Please do not open public issues, discussions or pull requests for
security problems.**

Report privately through GitHub:

1. Open the **Security** tab of the affected repository.
2. Click **Report a vulnerability**.
3. Describe the issue, the affected version and how to reproduce it.

If you are unsure which repository is affected, report it to
[limanmys/core](https://github.com/limanmys/core/security/advisories/new).

A useful report contains:

- the affected component and version (`/liman/server/storage/VERSION`),
- the required privileges (unauthenticated, regular user, extension, admin),
- step-by-step reproduction or a proof of concept,
- the impact you observed.

Please test only on installations you own. Do not access data that is not
yours, and do not run tests that degrade service for others.

## What to expect

- We acknowledge reports within **3 business days**.
- We share our assessment and a planned fix date within **10 business days**.
- We aim to release fixes for critical and high severity issues within
  **30 days**, and coordinate the disclosure date with you.
- We publish a GitHub Security Advisory (with a CVE when applicable) after
  the fix is released, and credit you unless you prefer to stay anonymous.

---

## Güvenlik Politikası (Türkçe)

Güvenlik açıklarını lütfen **herkese açık issue, tartışma veya pull request
olarak paylaşmayın.** İlgili deponun **Security** sekmesindeki **Report a
vulnerability** düğmesiyle gizli olarak bildirin; hangi depo olduğundan emin
değilseniz [limanmys/core](https://github.com/limanmys/core/security/advisories/new)
üzerinden bildirebilirsiniz.

Bildirimlere en geç **3 iş günü** içinde dönüş yapar, **10 iş günü** içinde
değerlendirmemizi paylaşırız. Kritik ve yüksek önemdeki açıkları **30 gün**
içinde düzeltmeyi hedefler, yayın tarihini sizinle birlikte belirleriz.
Düzeltme yayınlandıktan sonra GitHub Security Advisory yayımlar ve aksini
istemediğiniz sürece bildiren kişiye teşekkür ederiz.

Testleri yalnızca size ait kurulumlarda yapın; başkalarına ait verilere
erişmeyin ve hizmeti aksatacak testler yapmayın.
