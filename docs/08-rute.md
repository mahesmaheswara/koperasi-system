# Daftar Rute

Total 107 rute aplikasi, dihasilkan dari `php artisan route:list`. Rute `/admin/*` memerlukan peran admin; rute `/member/*` memerlukan akun anggota yang aktif.

## Publik dan autentikasi

| Metode | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/` | landing | LandingController@index |
| GET | `/api/public/stats` | public.stats | PublicStatsController@stats |
| GET | `/auth/verify-email/{token}` | verification.verify | Auth\EmailVerificationController@verify |
| GET | `/confirm-password` | password.confirm | Auth\ConfirmablePasswordController@show |
| POST | `/confirm-password` |  | Auth\ConfirmablePasswordController@store |
| GET | `/forgot-password` | password.request | Auth\PasswordResetLinkController@create |
| POST | `/forgot-password` | password.email | Auth\PasswordResetLinkController@store |
| GET | `/login` | login | Auth\AuthenticatedSessionController@create |
| POST | `/login` |  | Auth\AuthenticatedSessionController@store |
| POST | `/logout` | logout | Auth\AuthenticatedSessionController@destroy |
| GET | `/pending-approval` | pending.approval | Closure |
| GET | `/register` | register | Auth\RegisteredUserController@create |
| POST | `/register` |  | Auth\RegisteredUserController@store |
| POST | `/reset-password` | password.store | Auth\NewPasswordController@store |
| GET | `/reset-password/{token}` | password.reset | Auth\NewPasswordController@create |
| GET | `/verify-email` | verification.notice | Auth\EmailVerificationController@notice |
| POST | `/verify-email/resend` | verification.resend | Auth\EmailVerificationController@resend |

## Dashboard admin

| Metode | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/admin/dashboard` | admin.dashboard | Admin\DashboardController@index |
| GET | `/admin/dashboard/api/aging` | admin.dashboard.aging | Admin\DashboardApiController@aging |
| GET | `/admin/dashboard/api/alerts` | admin.dashboard.alerts | Admin\DashboardApiController@alerts |
| GET | `/admin/dashboard/api/due-this-week` | admin.dashboard.due-this-week | Admin\DashboardApiController@dueThisWeek |
| GET | `/admin/dashboard/api/financial-chart` | admin.dashboard.financial-chart | Admin\DashboardApiController@financialChart |
| GET | `/admin/dashboard/api/insight-chart` | admin.dashboard.insight-chart | Admin\DashboardApiController@insightChart |
| GET | `/admin/dashboard/api/loan-status` | admin.dashboard.loan-status | Admin\DashboardApiController@loanStatus |
| GET | `/admin/dashboard/api/online-requests` | admin.dashboard.online-requests | Admin\DashboardApiController@onlineRequests |
| GET | `/admin/dashboard/api/summary` | admin.dashboard.summary | Admin\DashboardApiController@summary |

## Anggota

| Metode | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/admin/anggota` | admin.anggota.index | Admin\AnggotaController@index |
| POST | `/admin/anggota` | admin.anggota.store | Admin\AnggotaController@store |
| GET | `/admin/anggota/api` | admin.anggota.api.list | Admin\AnggotaApiController@list |
| GET | `/admin/anggota/api/{anggota}/detail` | admin.anggota.api.show | Admin\AnggotaApiController@show |
| GET | `/admin/anggota/api/{anggota}/loans` | admin.anggota.api.loans | Admin\AnggotaApiController@loans |
| GET | `/admin/anggota/api/{anggota}/saving-transactions` | admin.anggota.api.saving-transactions | Admin\AnggotaApiController@savingTransactions |
| GET | `/admin/anggota/export` | admin.anggota.export | Admin\AnggotaController@export |
| PUT | `/admin/anggota/{anggota}` | admin.anggota.update | Admin\AnggotaController@update |
| DELETE | `/admin/anggota/{anggota}` | admin.anggota.destroy | Admin\AnggotaController@destroy |
| GET | `/admin/anggota/{anggota}` | admin.anggota.show | Admin\AnggotaController@show |
| POST | `/admin/anggota/{anggota}/approve` | admin.anggota.approve | Admin\AdminApprovalController@approve |
| POST | `/admin/anggota/{anggota}/reject` | admin.anggota.reject | Admin\AdminApprovalController@reject |
| POST | `/admin/anggota/{anggota}/reset-password` | admin.anggota.reset-password | Admin\AdminApprovalController@resetPassword |
| POST | `/admin/anggota/{anggota}/toggle-active` | admin.anggota.toggle-active | Admin\AdminApprovalController@toggleActive |

## Pinjaman

| Metode | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/admin/pinjaman` | admin.pinjaman.index | Admin\LoanController@index |
| POST | `/admin/pinjaman` | admin.pinjaman.store | Admin\LoanController@store |
| GET | `/admin/pinjaman/api` | admin.pinjaman.api.list | Admin\LoanApiController@list |
| GET | `/admin/pinjaman/api/members` | admin.pinjaman.api.members | Admin\LoanApiController@members |
| GET | `/admin/pinjaman/api/simulate` | admin.pinjaman.api.simulate | Admin\LoanController@simulate |
| GET | `/admin/pinjaman/api/{pinjaman}/installments` | admin.pinjaman.api.installments | Admin\LoanApiController@installments |
| GET | `/admin/pinjaman/api/{pinjaman}/payments` | admin.pinjaman.api.payments | Admin\LoanApiController@payments |
| GET | `/admin/pinjaman/export` | admin.pinjaman.export | Admin\LoanController@export |
| GET | `/admin/pinjaman/{pinjaman}` | admin.pinjaman.show | Admin\LoanController@show |
| POST | `/admin/pinjaman/{pinjaman}/approve` | admin.pinjaman.approve | Admin\LoanApprovalController@approve |
| POST | `/admin/pinjaman/{pinjaman}/payment` | admin.pinjaman.payment.store | Admin\PaymentController@store |
| GET | `/admin/pinjaman/{pinjaman}/print` | admin.pinjaman.print | Admin\LoanController@print |
| POST | `/admin/pinjaman/{pinjaman}/reject` | admin.pinjaman.reject | Admin\LoanApprovalController@reject |
| POST | `/admin/pinjaman/{pinjaman}/settle` | admin.pinjaman.settle | Admin\PaymentController@settle |
| GET | `/admin/pinjaman/{pinjaman}/settle-preview` | admin.pinjaman.settle.preview | Admin\PaymentController@previewSettle |

## Simpanan

| Metode | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/admin/simpanan` | admin.simpanan.index | Admin\SimpananController@index |
| GET | `/admin/simpanan/api/list` | admin.simpanan.api.list | Admin\SimpananApiController@list |
| GET | `/admin/simpanan/api/summary` | admin.simpanan.api.summary | Admin\SimpananApiController@summary |
| GET | `/admin/simpanan/api/{simpanan}/profit-history` | admin.simpanan.api.profit-history | Admin\SimpananApiController@profitHistory |
| GET | `/admin/simpanan/api/{simpanan}/transactions` | admin.simpanan.api.transactions | Admin\SimpananApiController@transactions |
| GET | `/admin/simpanan/export` | admin.simpanan.export | Admin\SimpananController@export |
| GET | `/admin/simpanan/rate` | admin.simpanan.rate.index | Admin\SavingRateController@index |
| POST | `/admin/simpanan/rate/distribute` | admin.simpanan.rate.distribute | Admin\SavingRateController@distribute |
| POST | `/admin/simpanan/rate/preview` | admin.simpanan.rate.preview | Admin\SavingRateController@preview |
| POST | `/admin/simpanan/rate/store` | admin.simpanan.rate.store | Admin\SavingRateController@store |
| GET | `/admin/simpanan/{simpanan}` | admin.simpanan.show | Admin\SimpananController@show |
| POST | `/admin/simpanan/{simpanan}/adjust` | admin.simpanan.adjust | Admin\SimpananController@adjust |
| POST | `/admin/simpanan/{simpanan}/deposit` | admin.simpanan.deposit | Admin\SimpananController@deposit |
| GET | `/admin/simpanan/{simpanan}/export-transactions` | admin.simpanan.export-transactions | Admin\SimpananController@exportTransactions |
| POST | `/admin/simpanan/{simpanan}/withdraw` | admin.simpanan.withdraw | Admin\SimpananController@withdraw |

## Pembukuan

| Metode | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/admin/pembukuan` | admin.pembukuan.index | Admin\PembukuanController@index |
| POST | `/admin/pembukuan/buka-buku` | admin.pembukuan.buka | Admin\PembukuanController@bukaBuku |
| GET | `/admin/pembukuan/buku-besar` | admin.pembukuan.buku-besar | Admin\PembukuanController@bukuBesar |
| GET | `/admin/pembukuan/jurnal` | admin.pembukuan.jurnal | Admin\PembukuanController@jurnal |
| POST | `/admin/pembukuan/jurnal` | admin.pembukuan.store | Admin\PembukuanController@store |
| GET | `/admin/pembukuan/jurnal/buat` | admin.pembukuan.create | Admin\PembukuanController@create |
| GET | `/admin/pembukuan/jurnal/{journal}` | admin.pembukuan.show | Admin\PembukuanController@show |
| POST | `/admin/pembukuan/jurnal/{journal}/balik` | admin.pembukuan.reverse | Admin\PembukuanController@reverse |
| GET | `/admin/pembukuan/laba-rugi` | admin.pembukuan.laba-rugi | Admin\PembukuanController@labaRugi |
| GET | `/admin/pembukuan/neraca` | admin.pembukuan.neraca | Admin\PembukuanController@neraca |
| GET | `/admin/pembukuan/neraca-saldo` | admin.pembukuan.neraca-saldo | Admin\PembukuanController@neracaSaldo |
| GET | `/admin/pembukuan/rekonsiliasi` | admin.pembukuan.rekonsiliasi | Admin\PembukuanController@rekonsiliasi |
| POST | `/admin/pembukuan/tutup-buku` | admin.pembukuan.tutup | Admin\PembukuanController@tutupBuku |

## SHU

| Metode | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/admin/shu` | admin.shu.index | Admin\ShuController@index |
| POST | `/admin/shu` | admin.shu.store | Admin\ShuController@store |
| GET | `/admin/shu/api/{shu}/distributions` | admin.shu.api.distributions | Admin\ShuApiController@distributions |
| GET | `/admin/shu/api/{shu}/other-incomes` | admin.shu.api.other-incomes | Admin\ShuApiController@otherIncomes |
| GET | `/admin/shu/create` | admin.shu.create | Admin\ShuController@create |
| GET | `/admin/shu/{shu}` | admin.shu.show | Admin\ShuController@show |
| POST | `/admin/shu/{shu}/calculate` | admin.shu.calculate | Admin\ShuController@calculate |
| POST | `/admin/shu/{shu}/distribute` | admin.shu.distribute | Admin\ShuController@distribute |
| GET | `/admin/shu/{shu}/export` | admin.shu.export | Admin\ShuController@export |
| POST | `/admin/shu/{shu}/income` | admin.shu.income.add | Admin\ShuController@addOtherIncome |
| DELETE | `/admin/shu/{shu}/income/{income}` | admin.shu.income.delete | Admin\ShuController@deleteOtherIncome |
| GET | `/admin/shu/{shu}/laporan` | admin.shu.laporan | Admin\ShuController@laporan |
| GET | `/admin/shu/{shu}/preview` | admin.shu.preview | Admin\ShuController@preview |
| POST | `/admin/shu/{shu}/simulate` | admin.shu.simulate | Admin\ShuController@simulate |
| GET | `/admin/shu/{shu}/slip/{distribution}` | admin.shu.slip | Admin\ShuController@slip |
| POST | `/admin/shu/{shu}/sync-ledger` | admin.shu.sync-ledger | Admin\ShuController@syncLedger |

## Portal anggota

| Metode | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/member/dashboard` | member.dashboard | Member\MemberController@dashboard |
| GET | `/member/pinjaman` | member.pinjaman | Member\MemberController@pinjaman |
| GET | `/member/pinjaman/{loan}` | member.pinjaman.detail | Member\MemberController@pinjamanDetail |
| GET | `/member/profile` | member.profile | Member\MemberController@profile |
| PUT | `/member/profile` | member.profile.update | Member\MemberController@updateProfile |
| POST | `/member/profile/avatar` | member.profile.avatar | Member\MemberController@updateAvatar |
| PUT | `/member/profile/password` | member.profile.password | Member\MemberController@updatePassword |
| GET | `/member/simpanan` | member.simpanan | Member\MemberController@simpanan |
