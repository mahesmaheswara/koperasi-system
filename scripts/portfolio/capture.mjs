/*
 * Mengambil screenshot semua halaman dari server demo (lihat scripts/portfolio/export.ps1).
 *
 * Env: BASE_URL, OUT_DIR, PW_MODULES (folder berisi node_modules/playwright-core),
 *      BROWSER_CHANNEL (msedge|chrome) atau BROWSER_PATH, CAPTURE_HOOK (opsional).
 */
import { createRequire } from 'node:module';
import { mkdirSync, writeFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const env = process.env;
const BASE = env.BASE_URL ?? 'http://127.0.0.1:8899';
const OUT = resolve(env.OUT_DIR ?? 'portfolio-export/screenshots');
const { chromium } = createRequire(pathToFileURL(resolve(env.PW_MODULES ?? '.', 'noop.js')))('playwright-core');

const ADMIN = 'admin@demo.test', MEMBER = 'anggota@demo.test', PASSWORD = 'demo-portfolio';
const Y = new Date().getFullYear();
const DESKTOP = { width: 1440, height: 900 }, PHONE = { width: 390, height: 844 };

const tab = (sel) => async (p) => { await p.click(sel); };
const call = (js) => async (p) => { await p.evaluate(js); };

// [nama berkas, judul, url, keterangan, opsi]
const GUEST = [
  ['01-landing', 'Halaman depan', '/', 'Halaman publik dengan statistik koperasi.'],
  ['02-login', 'Masuk', '/login', 'Satu pintu masuk; tujuan ditentukan oleh peran.'],
  ['03-daftar', 'Pendaftaran anggota', '/register', 'Akun baru berstatus menunggu sampai disetujui admin.'],
];
const ADMIN_SHOTS = [
  ['10-dashboard-pusat-kendali', 'Pusat Kendali', '/admin/dashboard', 'KPI, daftar perlu tindakan, dan skor kesehatan sistem.', { full: false }],
  ['11-dashboard-lengkap', 'Dashboard lengkap', '/admin/dashboard', 'Seluruh dashboard: penagihan, grafik, komposisi, aktivitas, analitik detail.', { max: 6000 }],
  ['20-anggota-daftar', 'Daftar anggota', '/admin/anggota', 'Pencarian, saringan, dan persetujuan pendaftar.'],
  ['21-anggota-tambah', 'Tambah anggota', '/admin/anggota', 'Formulir anggota baru.', { act: call('anggota.openTambah()'), full: false }],
  ['22-anggota-pinjaman', 'Profil anggota: Pinjaman', '/admin/anggota/2', 'Profil keuangan satu anggota: utang, pembayaran, jadwal.'],
  ['23-anggota-pembayaran', 'Profil anggota: Pembayaran', '/admin/anggota/2', 'Riwayat pembayaran.', { act: tab('[data-tab=pembayaran]') }],
  ['24-anggota-simpanan', 'Profil anggota: Simpanan', '/admin/anggota/2', 'Saldo dan mutasi tiga jenis simpanan.', { act: tab('[data-tab=simpanan]') }],
  ['25-anggota-shu', 'Profil anggota: SHU & Bagi Hasil', '/admin/anggota/2', 'SHU dan bagi hasil yang diterima.', { act: tab('[data-tab=shu]') }],
  ['26-anggota-aktivitas', 'Profil anggota: Aktivitas', '/admin/anggota/2', 'Linimasa kejadian.', { act: tab('[data-tab=aktivitas]') }],
  ['27-anggota-risiko', 'Profil anggota: Risiko', '/admin/anggota/2', 'Skor kredit dan catatan risiko.', { act: tab('[data-tab=risiko]') }],
  ['30-pinjaman-daftar', 'Daftar pinjaman', '/admin/pinjaman', 'Portofolio pinjaman per status.'],
  ['31-pinjaman-buat', 'Ajukan pinjaman', '/admin/pinjaman', 'Formulir pengajuan dengan simulasi angsuran.', { act: call('pinjaman.openBuat()'), full: false }],
  ['32-pinjaman-detail', 'Detail pinjaman', '/admin/pinjaman/1', 'Jadwal angsuran bulat dan alokasi pokok/jasa.'],
  ['33-pinjaman-bayar', 'Bayar angsuran', '/admin/pinjaman/1', 'Pembayaran dialokasikan ke angsuran tertua.', { act: call('showPinjaman.openBayar()'), full: false }],
  ['40-simpanan-daftar', 'Daftar simpanan', '/admin/simpanan', 'Saldo pokok, wajib, dan sukarela.'],
  ['41-simpanan-detail', 'Detail simpanan', { from: '/admin/simpanan', href: /\/admin\/simpanan\/\d+$/, fallback: '/admin/simpanan/3' }, 'Mutasi satu rekening.'],
  ['42-simpanan-setor', 'Setor simpanan', '/admin/simpanan/3', 'Formulir setoran.', { act: call('showSimpanan.openDeposit()'), full: false }],
  ['43-bagi-hasil', 'Rate & bagi hasil', '/admin/simpanan/rate', 'Pengaturan rate dan distribusi bagi hasil bulanan.'],
  ['50-pembukuan', 'Pembukuan', '/admin/pembukuan', 'Ringkasan buku besar dan status tahun buku.'],
  ['51-jurnal', 'Jurnal umum', '/admin/pembukuan/jurnal', 'Jurnal otomatis dan manual.'],
  ['52-jurnal-manual', 'Jurnal manual', '/admin/pembukuan/jurnal/buat', 'Formulir jurnal; debit dan kredit harus sama.'],
  ['53-buku-besar', 'Buku besar', '/admin/pembukuan/buku-besar', 'Mutasi per akun dengan saldo berjalan.'],
  ['54-neraca', 'Neraca', '/admin/pembukuan/neraca', 'Aktiva dan pasiva per tanggal.'],
  ['55-neraca-saldo', 'Neraca saldo', '/admin/pembukuan/neraca-saldo', 'Total debit dan kredit per akun.'],
  ['56-laba-rugi', 'Laba rugi (PHU)', `/admin/pembukuan/laba-rugi?year=${Y}`, 'Pendapatan, beban, dan pembagian SHU.'],
  ['57-rekonsiliasi', 'Rekonsiliasi', '/admin/pembukuan/rekonsiliasi', 'Buku besar dicocokkan dengan buku bantu.'],
  ['60-shu-daftar', 'Periode SHU', '/admin/shu', 'Daftar periode dan statusnya.'],
  ['61-shu-ringkasan', 'SHU: Ringkasan', '/admin/shu/1', 'Alur dana dan statistik penerima.'],
  ['62-shu-anggota', 'SHU: Anggota', '/admin/shu/1', 'Hitungan per anggota.', { act: tab('[data-tab=anggota]') }],
  ['63-shu-simulator', 'SHU: Simulator', '/admin/shu/1', 'Uji persentase pos tanpa menyimpan.', { act: tab('[data-tab=simulator]') }],
  ['64-shu-kontrol', 'SHU: Kontrol & Audit', '/admin/shu/1', 'Pemeriksaan konsistensi dan jejak audit.', { act: tab('[data-tab=kontrol]') }],
  ['65-shu-laporan-rat', 'Laporan RAT', '/admin/shu/1/laporan', 'Laporan A4 untuk Rapat Anggota Tahunan.', { max: 4000 }],
];
const MEMBER_SHOTS = [
  ['70-portal-dashboard', 'Portal anggota: Beranda', '/member/dashboard', 'Ringkasan simpanan dan pinjaman milik sendiri.'],
  ['71-portal-simpanan', 'Portal anggota: Simpanan', '/member/simpanan', 'Saldo dan mutasi.'],
  ['72-portal-pinjaman', 'Portal anggota: Pinjaman', '/member/pinjaman', 'Daftar pinjaman sendiri.'],
  ['73-portal-pinjaman-detail', 'Portal anggota: Detail pinjaman', '/member/pinjaman/1', 'Jadwal dan sisa angsuran.'],
  ['74-portal-profil', 'Portal anggota: Profil', '/member/profile', 'Data diri dan ganti password.'],
];
const PHONE_ADMIN = [
  ['80-ponsel-dashboard', 'Ponsel: Pusat Kendali', '/admin/dashboard', 'Dashboard admin di layar 390 px.', { full: false }],
  ['81-ponsel-pinjaman', 'Ponsel: Detail pinjaman', '/admin/pinjaman/1', 'Detail pinjaman di layar 390 px.', { full: false }],
];
const PHONE_MEMBER = [
  ['82-ponsel-portal', 'Ponsel: Portal anggota', '/member/dashboard', 'Portal anggota di layar 390 px.', { full: false }],
];

mkdirSync(OUT, { recursive: true });
const manifest = [];
const problems = [];

const launch = env.BROWSER_PATH ? { executablePath: env.BROWSER_PATH } : { channel: env.BROWSER_CHANNEL ?? 'msedge' };
const browser = await chromium.launch(launch);

async function session(viewport, email) {
  const ctx = await browser.newContext({ viewport, locale: 'id-ID', deviceScaleFactor: viewport === PHONE ? 2 : 1.5, reducedMotion: 'reduce' });
  if (env.CAPTURE_HOOK) await (await import(pathToFileURL(resolve(env.CAPTURE_HOOK)))).default(ctx);
  const page = await ctx.newPage();
  if (email) {
    await page.goto(`${BASE}/login`);
    await page.fill('input[name=email]', email);
    await page.fill('input[name=password]', PASSWORD);
    await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/login'), { timeout: 15000 }), page.click('button[type=submit]')])
      // Akun demo hanya ada di database demo. Gagal masuk = server memakai database lain: berhenti.
      .catch(() => { throw new Error(`Login ${email} gagal. Server bukan memakai database demo; pengambilan gambar dibatalkan.`); });
  }
  return { ctx, page };
}

async function shoot(page, list, group, device) {
  for (const [name, title, target, note, opt = {}] of list) {
    const errors = [];
    const onErr = (e) => errors.push(String(e));
    page.on('pageerror', onErr);
    try {
      let url = target;
      if (typeof target === 'object') {
        await page.goto(BASE + target.from, { waitUntil: 'networkidle' });
        const links = await page.$$eval('a[href]', (a) => a.map((x) => new URL(x.href).pathname));
        url = links.find((l) => target.href.test(l)) ?? target.fallback;
      }
      const res = await page.goto(BASE + url, { waitUntil: 'networkidle', timeout: 45000 });
      if (!res || res.status() >= 400) throw new Error(`HTTP ${res?.status()}`);
      if (new URL(page.url()).pathname !== new URL(BASE + url).pathname) throw new Error(`dialihkan ke ${page.url()}`);
      if (opt.act) await opt.act(page);
      await page.waitForTimeout(900);
      const full = opt.full !== false;
      const size = await page.evaluate(() => ({ width: innerWidth, height: document.documentElement.scrollHeight }));
      // Halaman sangat panjang dipotong supaya gambarnya tetap terbaca.
      const clip = full ? { x: 0, y: 0, width: size.width, height: Math.min(size.height, opt.max ?? 2400) } : undefined;
      await page.screenshot({ path: join(OUT, `${name}.png`), fullPage: full, clip });
      manifest.push({ file: `${name}.png`, group, device, title, url, note });
      console.log(`  OK  ${name}`);
    } catch (e) {
      problems.push({ name, url: String(target.from ?? target), error: e.message.split('\n')[0] });
      console.log(`  !!  ${name}: ${e.message.split('\n')[0]}`);
    }
    if (errors.length) problems.push({ name, error: `JS: ${errors[0]}` });
    page.off('pageerror', onErr);
  }
}

try {
  for (const [vp, email, list, group, device] of [
    [DESKTOP, null, GUEST, 'Publik', 'desktop'],
    [DESKTOP, ADMIN, ADMIN_SHOTS, 'Admin', 'desktop'],
    [DESKTOP, MEMBER, MEMBER_SHOTS, 'Portal anggota', 'desktop'],
    [PHONE, ADMIN, PHONE_ADMIN, 'Ponsel', 'ponsel'],
    [PHONE, MEMBER, PHONE_MEMBER, 'Ponsel', 'ponsel'],
  ]) {
    const { ctx, page } = await session(vp, email);
    await shoot(page, list, group, device);
    await ctx.close();
  }
} finally {
  await browser.close();
}

writeFileSync(join(OUT, 'manifest.json'), JSON.stringify({ generated_at: new Date().toISOString(), shots: manifest, problems }, null, 2));
let md = '# Galeri Screenshot\n\nSemua data pada gambar adalah data fiktif dari `php artisan demo:portfolio`.\n';
for (const g of [...new Set(manifest.map((m) => m.group))]) {
  md += `\n## ${g}\n`;
  for (const m of manifest.filter((x) => x.group === g)) md += `\n### ${m.title}\n\n${m.note} Rute: \`${m.url}\`\n\n![${m.title}](${m.file})\n`;
}
writeFileSync(join(OUT, 'README.md'), md);
console.log(`\n${manifest.length} gambar, ${problems.length} masalah -> ${OUT}`);
process.exitCode = manifest.length ? 0 : 1;
