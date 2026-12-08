# Jawaban formulir: perlindungan data pribadi

Disalin ke formulir mitra/periklanan yang menanyakan bagaimana perusahaan
melindungi data pribadi calon pelanggan. Ditulis dalam bahasa Inggris karena
yang membacanya peninjau formulir, bukan pengunjung situs.

**Jangan mengarang di sini.** Tiap kalimat di bawah menggambarkan sesuatu yang
benar-benar ada di kode. Kalau suatu saat ada yang dicabut, cabut juga
kalimatnya — klaim perlindungan yang tidak terbukti jauh lebih merusak daripada
daftar yang pendek. Yang disebut di sini juga harus cocok dengan isi
`resources/views/pages/kebijakan-privasi.blade.php`.

---

## 27. How does your company protect its current and potential customers' personal information?

> We collect only the data we need to answer an enquiry or service an account —
> typically a name, phone number and email address. For students who enrolled
> using our referral code, we also record the enrolment details we need to
> verify their cashback entitlement: student number, name, email, study
> programme, intake period and admission route. We take nothing else from the
> university's academic systems — no grades, transcripts, academic history or
> tuition payment records. We do not buy data from third parties, and we never
> sell, rent or trade personal data.
>
> Technical safeguards on our platform:
>
> - **Encryption in transit.** All pages and form submissions are served over
>   HTTPS/TLS.
> - **Passwords are never stored in readable form.** Only a bcrypt hash is kept,
>   which cannot be reversed — including by us.
> - **Sensitive files are stored outside the public web root.** Payment receipts
>   and uploaded documents cannot be reached by direct URL; every request is
>   authorised against the requesting account before the file is served.
> - **Role-based access control.** The administration panel is restricted to
>   administrator accounts. Students can only see their own records, and
>   requests for another person's data are rejected.
> - **Brute-force and abuse limits.** Sign-in attempts are rate-limited per
>   account and per IP address, and public forms are rate-limited per IP
>   address.
> - **CSRF protection** on every form, so another site cannot submit changes on
>   a visitor's behalf.
> - **Immutable audit trail.** Every action on a cashback claim — submitted,
>   approved, rejected, paid, receipt replaced — is recorded with the actor and
>   timestamp, and those records are never edited after they are written.
> - **Data minimisation as an ongoing practice.** We remove fields once we find
>   we do not need them; bank account holder names, for example, are now taken
>   from existing records instead of being re-entered.
>
> Organisational measures: access to the administration panel is limited to a
> small number of named accounts, and our privacy policy sets out how an
> individual can request access to, correction of, or deletion of their data. We
> respond to such requests within 3×24 hours on working days, in line with
> Indonesia's Personal Data Protection Law (Law No. 27 of 2022), and we commit
> to notifying affected individuals and the supervisory authority within the
> same period in the event of a breach.
>
> We use Google Analytics, Google Ads, Meta Pixel and TikTok Pixel for traffic
> measurement and advertising. These receive usage data such as pages viewed and
> IP address; we do not pass names, phone numbers, email addresses or financial
> details to them. All of this is disclosed in our privacy policy.
>
> Please note: unsia.my.id is operated independently as an authorised marketing
> partner of Universitas Siber Asia. It is not the university's official site,
> and we are not the data controller for the university's academic systems.
> Student applications are completed on the university's own portal at
> pmb.unsia.ac.id, which has its own privacy policy.

## Please include a link to your privacy policy.

```
https://unsia.my.id/kebijakan-privasi
```
