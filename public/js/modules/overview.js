let selectedYear = new Date().getFullYear();

document.addEventListener("DOMContentLoaded", function () {
    initDashboard();
});

// =======================
// INIT DASHBOARD
// =======================
function initDashboard() {
    loadSummary();
    loadTopLoans();
    loadTopMembers();
}

// =======================
// LOAD SUMMARY KPI
// =======================
async function loadSummary() {

    const container = document.getElementById('kpi-container');
    container.innerHTML = "Loading...";

    try {
        const response = await fetch(`/admin/dashboard/summary?year=${selectedYear}`);
        const data = await response.json();

        container.innerHTML = `
            <div class="card">
                Total Aset<br>
                <strong>${formatRupiah(data.total_assets)}</strong><br>
                ${renderGrowth(data.total_assets_growth)}
            </div>

            <div class="card">
                Total Simpanan<br>
                <strong>${formatRupiah(data.total_savings)}</strong><br>
                ${renderGrowth(data.total_savings_growth)}
            </div>

            <div class="card">
                Pinjaman Aktif<br>
                <strong>${data.total_active_loans}</strong>
            </div>

            <div class="card">
                Outstanding<br>
                <strong>${formatRupiah(data.outstanding)}</strong>
            </div>

            <div class="card">
                SHU<br>
                <strong>${formatRupiah(data.shu)}</strong>
            </div>

            <div class="card">
                NPL<br>
                <strong>${data.npl}%</strong>
            </div>
        `;

    } catch (error) {
        container.innerHTML = "Failed to load KPI";
        console.error(error);
    }
}

// =======================
// LOAD TOP LOANS
// =======================
function loadTopLoans() {

    fetch(`/admin/dashboard/top-loans?year=${selectedYear}`)
        .then(res => res.json())
        .then(data => {

            let html = '<table class="table table-sm">';
            html += '<thead><tr><th>Member</th><th>Amount</th><th>Status</th></tr></thead><tbody>';

            data.forEach(loan => {
                html += `
                    <tr>
                        <td>${loan.member_name}</td>
                        <td>${formatRupiah(loan.principal)}</td>
                        <td>${loan.status}</td>
                    </tr>
                `;
            });

            html += '</tbody></table>';

            document.getElementById('topLoansContainer').innerHTML = html;
        })
        .catch(err => {
            console.error(err);
            document.getElementById('topLoansContainer').innerHTML = 'Failed to load data';
        });
}

// =======================
// LOAD TOP MEMBERS
// =======================
function loadTopMembers() {

    const container = document.getElementById('top-members');
    if (!container) return;

    container.innerHTML = "Loading...";

    fetch(`/admin/dashboard/top-members?year=${selectedYear}`)
        .then(res => res.json())
        .then(data => {

            let html = '<table class="table table-sm">';
            html += '<thead><tr><th>Member</th><th>Total Loan</th></tr></thead><tbody>';

            data.forEach(member => {
                html += `
                    <tr>
                        <td>${member.name}</td>
                        <td>${formatRupiah(member.total_loan)}</td>
                    </tr>
                `;
            });

            html += '</tbody></table>';

            container.innerHTML = html;
        })
        .catch(err => {
            console.error(err);
            container.innerHTML = "Failed to load Top Members";
        });
}

