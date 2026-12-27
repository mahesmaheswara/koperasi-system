'use strict';

/* ── State & chart instances ─────────────────────────────────── */
let _donutChart=null, _loanChart=null, _savingsChart=null, _insightChart=null;
let _activeCard=null;
let _state={ year:new Date().getFullYear(), pengajuanPage:1, duePage:1 };

function getCsrf(){ return document.querySelector('meta[name="csrf-token"]')?.content||''; }
function formatRp(v){ const n=parseFloat(v)||0; if(n>=1e9)return'Rp '+(n/1e9).toFixed(1)+'M'; if(n>=1e6)return'Rp '+(n/1e6).toFixed(1)+' jt'; return'Rp '+n.toLocaleString('id-ID'); }
function formatRpFull(v){ return'Rp '+(parseFloat(v)||0).toLocaleString('id-ID',{minimumFractionDigits:2}); }
function removeSkeleton(el){ el?.classList.remove('skeleton'); }

async function apiFetch(url){
    const res=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':getCsrf()}});
    return res.json();
}
async function apiPost(url,body){
    const res=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':getCsrf()},body:JSON.stringify(body)});
    return res.json();
}

/* ============================================================
   SUMMARY CARDS
   ============================================================ */
async function loadSummary(){
    try{
        const {data}=await apiFetch(`/admin/dashboard/api/summary?year=${_state.year}`);
        setCard('card-total_simpanan', formatRp(data.total_simpanan));
        setCard('card-total_pinjaman', formatRp(data.total_pinjaman));
        setCard('card-total_anggota',  data.total_anggota+' anggota');
        // Bagi Hasil — tampilkan nilai + label bulan yang tepat
        const bagiHasil = data.bagi_hasil_bulan_ini;
        const bagiHasilLabel = data.bagi_hasil_label || '';
        const currentMonthLabel = new Date().toLocaleDateString('id-ID', {month:'short', year:'numeric'});
        const isCurrentMonth = bagiHasilLabel === currentMonthLabel;
        if (bagiHasil > 0) {
            const suffix = !isCurrentMonth && bagiHasilLabel ? ` (${bagiHasilLabel})` : '';
            setCard('card-bagi_hasil_bulan_ini', formatRp(bagiHasil) + suffix);
        } else if (data.bagi_hasil_pending) {
            setCard('card-bagi_hasil_bulan_ini', 'Pending');
        } else {
            setCard('card-bagi_hasil_bulan_ini', 'Belum ada');
        }
        const nplEl=document.getElementById('card-npl_ratio');
        if(nplEl){ nplEl.textContent=data.npl_ratio+'%'; removeSkeleton(nplEl); nplEl.style.color=data.npl_ratio>5?'var(--danger)':data.npl_ratio>2?'var(--warning)':'var(--success)'; }
        const ovEl=document.getElementById('card-total_overdue');
        if(ovEl){ ovEl.textContent=formatRp(data.total_overdue); removeSkeleton(ovEl); if(data.total_overdue>0)ovEl.style.color='var(--danger)'; }
        const dot=document.getElementById('notifDot');
        if(dot&&data.pinjaman_pending>0)dot.style.display='block';
    }catch(e){console.error('[Summary]',e);}
}
function setCard(id,val){ const el=document.getElementById(id); if(!el)return; el.textContent=val; removeSkeleton(el); }

/* ============================================================
   FINANCIAL OVERVIEW
   ============================================================ */
async function loadFinancial(){
    try{
        const [{data:s}]=await Promise.all([apiFetch(`/admin/dashboard/api/summary?year=${_state.year}`)]);
        const totalS=parseFloat(s.total_simpanan)||0, totalP=parseFloat(s.total_pinjaman)||0;
        const total=totalS+totalP;
        const el=document.getElementById('totalDana'); if(el)el.textContent=formatRpFull(total);
        const pctP=total>0?Math.round((totalP/total)*100):0, pctS=total>0?Math.round((totalS/total)*100):0;
        const pP=document.getElementById('pctPinjaman'),pS=document.getElementById('pctSimpanan');
        if(pP)pP.textContent=pctP+'%'; if(pS)pS.textContent=pctS+'%';
        renderDonut(pctP,pctS);
    }catch(e){console.error('[Financial]',e);}
}
function renderDonut(pP,pS){
    const ctx=document.getElementById('donutChart'); if(!ctx)return;
    if(_donutChart)_donutChart.destroy();
    _donutChart=new Chart(ctx,{type:'doughnut',data:{labels:['Pinjaman','Simpanan'],datasets:[{data:[pP,pS],backgroundColor:['#1a56db','#10b981'],borderWidth:0}]},options:{responsive:false,cutout:'65%',plugins:{legend:{display:false}}}});
}

/* ============================================================
   ANALYTICS CHARTS
   ============================================================ */
async function loadAnalytics(){
    try{
        const {data}=await apiFetch(`/admin/dashboard/api/financial-chart?year=${_state.year}`);
        renderLine('loanGrowthChart',data.labels,data.loans,'#1a56db','_loanChart');
        renderLine('savingsGrowthChart',data.labels,data.savings,'#10b981','_savingsChart');
    }catch(e){console.error('[Analytics]',e);}
}
function renderLine(id,labels,values,color,key){
    const ctx=document.getElementById(id); if(!ctx)return;
    if(window[key])window[key].destroy();
    window[key]=new Chart(ctx,{type:'line',data:{labels,datasets:[{data:values,borderColor:color,backgroundColor:color+'18',borderWidth:2,fill:true,tension:0.4,pointRadius:3,pointBackgroundColor:color}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>' '+formatRp(c.raw)}}},scales:{x:{grid:{display:false},ticks:{font:{size:9},color:'#94a3b8'}},y:{grid:{color:'#f1f5f9'},ticks:{font:{size:9},color:'#94a3b8',callback:v=>formatRp(v)}}}}});
}

/* ============================================================
   ONLINE REQUESTS — Pengajuan pinjaman (clickable approve/reject)
   ============================================================ */
async function loadOnlineRequests(page=1){
    _state.pengajuanPage=page;
    try{
        const res=await apiFetch(`/admin/dashboard/api/online-requests?per_page=5&page=${page}`);
        const tbody=document.getElementById('table-pengajuan'); if(!tbody)return;
        if(!res.data?.length){
            tbody.innerHTML=`<tr class="empty-row"><td colspan="4">Tidak ada data</td></tr>`;
        }else{
            tbody.innerHTML=res.data.map(r=>`
                <tr style="cursor:pointer" onclick="window.location.href='${r.url_show}'">
                    <td>${r.created_at}</td>
                    <td><span style="font-weight:600">${r.anggota}</span><br><span style="font-size:.72rem;color:var(--text-muted)">${r.email}</span></td>
                    <td class="rp-value">${formatRp(r.principal)}<br><span style="font-size:.72rem;color:var(--text-muted)">${r.tenor} · ${r.bunga}/bln</span></td>
                    <td onclick="event.stopPropagation()">
                        <div class="action-group">
                            <button class="btn btn-outline btn-sm" style="color:var(--success)" onclick="dashApprove(${r.id},'${r.anggota}',true,'${r.url_approve}')" title="Setujui">✓</button>
                            <button class="btn btn-danger btn-sm" onclick="dashApprove(${r.id},'${r.anggota}',false,'${r.url_reject}')" title="Tolak">✕</button>
                        </div>
                    </td>
                </tr>`).join('');
        }
        const badge=document.getElementById('badge-pengajuan');
        if(badge){badge.textContent=res.total;badge.classList.toggle('zero',res.total===0);}
        updatePag('pengajuan',res.current_page,res.last_page,res.total,res.data?.length||0);
    }catch(e){console.error('[Requests]',e);}
}

/* ── Approve/Reject modal ────────────────────────────────────── */
function dashApprove(id,name,isApprove,url){
    const modal=document.getElementById('modalApproveReject');
    const title=document.getElementById('approveRejectTitle');
    const body=document.getElementById('approveRejectBody');
    const btn=document.getElementById('btnApproveRejectConfirm');

    title.textContent=isApprove?'Setujui Pinjaman':'Tolak Pinjaman';
    body.innerHTML=isApprove
        ?`<p>Yakin ingin <strong>menyetujui</strong> pengajuan pinjaman dari <strong>${name}</strong>?</p><p style="margin-top:8px;color:var(--text-muted);font-size:.8rem;">Jadwal angsuran akan dibuat otomatis setelah disetujui.</p>`
        :`<p>Yakin ingin <strong>menolak</strong> pengajuan pinjaman dari <strong>${name}</strong>?</p>`;
    btn.className=`btn ${isApprove?'btn-primary':'btn-danger'}`;
    btn.textContent=isApprove?'Setujui':'Tolak';
    btn.onclick=async()=>{
        btn.disabled=true; btn.textContent='Memproses...';
        try{
            const res=await apiPost(url,{});
            if(res.success){ modal.classList.remove('open'); loadAll(); }
            else alert(res.message||'Gagal');
        }catch(e){console.error(e);}
        finally{btn.disabled=false;}
    };
    modal.classList.add('open');
}

/* ============================================================
   DUE THIS WEEK — Angsuran jatuh tempo minggu ini
   ============================================================ */
async function loadDueThisWeek(page=1){
    _state.duePage=page;
    try{
        const res=await apiFetch(`/admin/dashboard/api/due-this-week?per_page=5&page=${page}`);
        const tbody=document.getElementById('table-due'); if(!tbody)return;

        const statusBadge={
            unpaid:'<span class="badge badge-secondary">Belum Bayar</span>',
            partial:'<span class="badge badge-warning">Partial</span>',
            overdue:'<span class="badge badge-danger">Overdue</span>',
        };

        if(!res.data?.length){
            tbody.innerHTML=`<tr class="empty-row"><td colspan="5">Tidak ada angsuran jatuh tempo minggu ini</td></tr>`;
        }else{
            tbody.innerHTML=res.data.map(r=>`
                <tr style="cursor:pointer" onclick="window.location.href='${r.url_show}'">
                    <td style="font-weight:600">${r.anggota}</td>
                    <td style="text-align:center">${r.no}</td>
                    <td>${r.due_date}</td>
                    <td class="rp-value">${formatRp(r.remaining)}</td>
                    <td>${statusBadge[r.status]||r.status}</td>
                </tr>`).join('');
        }
        const badge=document.getElementById('badge-due');
        if(badge){badge.textContent=res.total;badge.classList.toggle('zero',res.total===0);}
        updatePag('due',res.current_page,res.last_page,res.total,res.data?.length||0);
    }catch(e){console.error('[DueThisWeek]',e);}
}

/* ============================================================
   SETORAN WAJIB BULAN INI — Anggota yang belum setor
   ============================================================ */
async function loadSetoranWajib(){
    try{
        // Ambil anggota dengan saldo wajib = 0 sebagai proxy "belum setor"
        const res=await apiFetch('/admin/simpanan/api/list?per_page=10');
        if(!res.success)return;

        const tbody=document.getElementById('table-setoran'); if(!tbody)return;
        const noSetoran=res.data?.filter(d=>d.wajib===0)||[];

        const badge=document.getElementById('badge-setoran');
        if(badge){badge.textContent=noSetoran.length;badge.classList.toggle('zero',noSetoran.length===0);}

        if(!noSetoran.length){
            tbody.innerHTML=`<tr class="empty-row"><td colspan="3">Semua anggota sudah setor wajib</td></tr>`;
        }else{
            tbody.innerHTML=noSetoran.map(r=>`
                <tr style="cursor:pointer" onclick="window.location.href='/admin/simpanan/${r.id}'">
                    <td>#${r.id}</td>
                    <td style="font-weight:600">${r.name}</td>
                    <td class="rp-value" style="color:var(--danger)">Rp 0</td>
                </tr>`).join('');
        }
        const info=document.getElementById('info-setoran');
        if(info)info.textContent=`${noSetoran.length} anggota`;
    }catch(e){console.error('[Setoran]',e);}
}

/* ============================================================
   OVERDUE TABLE
   ============================================================ */
async function loadOverdueTable(){
    try{
        const res=await apiFetch('/admin/pinjaman/api/?status=overdue&per_page=5');
        const tbody=document.getElementById('table-overdue'); if(!tbody)return;
        const badge=document.getElementById('badge-overdue');
        if(badge){badge.textContent=res.total||0;badge.classList.toggle('zero',(res.total||0)===0);}
        if(!res.data?.length){
            tbody.innerHTML=`<tr class="empty-row"><td colspan="4">Tidak ada data</td></tr>`;
        }else{
            tbody.innerHTML=res.data.map(r=>`
                <tr style="cursor:pointer" onclick="window.location.href='/admin/pinjaman/${r.id}'">
                    <td>#${r.id}</td>
                    <td style="font-weight:600">${r.anggota}</td>
                    <td>-</td>
                    <td class="rp-value" style="color:var(--danger)">${formatRp(r.remaining)}</td>
                </tr>`).join('');
        }
        const info=document.getElementById('info-overdue');
        if(info)info.textContent=`${res.total||0} pinjaman`;
    }catch(e){console.error('[Overdue]',e);}
}

/* ============================================================
   ALERTS — Clickable
   ============================================================ */
async function loadAlerts(){
    try{
        const {data}=await apiFetch('/admin/dashboard/api/alerts');
        const list=document.getElementById('alertsList'); if(!list)return;

        const icons={
            'alert-triangle':'<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
            'calendar':'<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
            'clock':'<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
            'user-x':'<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="18" y1="8" x2="23" y2="13"/><line x1="23" y1="8" x2="18" y2="13"/></svg>',
            'check-circle':'<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
            'gift':'<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>',
        };

        list.innerHTML=data.map(a=>`
            <div class="alert-item ${a.type}" style="${a.url?'cursor:pointer;':''}" ${a.url?`onclick="window.location.href='${a.url}'"`:''}>
                <div class="alert-icon">${icons[a.icon]||''}</div>
                <div style="flex:1">
                    <div class="alert-title">${a.title}</div>
                    <div class="alert-message">${a.message}</div>
                </div>
                ${a.url?'<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;opacity:.4"><polyline points="9 18 15 12 9 6"/></svg>':''}
            </div>`).join('');

        const badgeAlerts=document.getElementById('badge-alerts');
        if(badgeAlerts){
            const dc=data.filter(a=>a.type==='danger'||a.type==='warning').length;
            badgeAlerts.textContent=dc>0?`${dc} peringatan`:'normal';
            badgeAlerts.className=`badge ${dc>0?'badge-warning':'badge-success'}`;
        }
    }catch(e){console.error('[Alerts]',e);}
}

/* ============================================================
   INSIGHT PANEL — chart dari API, support doughnut & bar/line
   ============================================================ */
const insightTitles={
    total_simpanan:'Setoran Simpanan per Bulan',
    total_pinjaman:'Pinjaman Dicairkan per Bulan',
    total_anggota:'Distribusi Status Anggota',
    bagi_hasil_bulan_ini:'Bagi Hasil Didistribusikan per Bulan',
    npl_ratio:'Trend NPL Ratio (%)',
    total_overdue:'Tagihan Overdue per Bulan',
};

async function toggleInsight(cardKey){
    const panel=document.getElementById('insightPanel');
    if(_activeCard===cardKey){closeInsight();return;}
    _activeCard=cardKey;
    document.querySelectorAll('.summary-card').forEach(c=>c.classList.toggle('active',c.dataset.card===cardKey));
    const titleEl=document.getElementById('insightPanelTitle');
    if(titleEl)titleEl.textContent=insightTitles[cardKey]||'Detail';
    panel.classList.add('visible');

    try{
        const {data}=await apiFetch(`/admin/dashboard/api/insight-chart?card=${cardKey}&year=${_state.year}`);
        renderInsightChart(data);
    }catch(e){console.error('[InsightChart]',e);}
}

function closeInsight(){
    _activeCard=null;
    document.getElementById('insightPanel')?.classList.remove('visible');
    document.querySelectorAll('.summary-card').forEach(c=>c.classList.remove('active'));
}

function renderInsightChart(data){
    const ctx=document.getElementById('insightChart'); if(!ctx)return;
    if(_insightChart)_insightChart.destroy();

    const isPercent=data.label?.includes('%');
    const isDoughnut=data.chart_type==='doughnut';

    if(isDoughnut){
        _insightChart=new Chart(ctx,{
            type:'doughnut',
            data:{labels:data.labels,datasets:[{data:data.values,backgroundColor:data.colors||['#10b981','#ef4444'],borderWidth:0,hoverOffset:4}]},
            options:{responsive:true,maintainAspectRatio:false,cutout:'60%',plugins:{legend:{display:true,position:'bottom'},tooltip:{callbacks:{label:c=>` ${c.label}: ${c.raw}`}}}}
        });

        // Stats
        const statsEl=document.getElementById('insightStats');
        if(statsEl&&data.stats){
            statsEl.innerHTML=`
                <div style="font-size:.75rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">Status</div>
                <div style="margin-bottom:10px;"><div style="font-size:.75rem;color:var(--text-muted)">Total</div><div style="font-size:1rem;font-weight:700">${data.stats.total} anggota</div></div>
                <div style="margin-bottom:10px;display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:#10b981;flex-shrink:0"></span><div><div style="font-size:.72rem;color:var(--text-muted)">Aktif</div><div style="font-weight:700;color:#10b981">${data.stats.aktif}</div></div></div>
                <div style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:#ef4444;flex-shrink:0"></span><div><div style="font-size:.72rem;color:var(--text-muted)">Non-aktif</div><div style="font-weight:700;color:#ef4444">${data.stats.nonaktif}</div></div></div>`;
        }
        return;
    }

    _insightChart=new Chart(ctx,{
        type:data.chart_type||'bar',
        data:{labels:data.labels,datasets:[{label:data.label,data:data.values,backgroundColor:(data.color||'#1a56db')+'33',borderColor:data.color||'#1a56db',borderWidth:1.5,borderRadius:4,fill:true,tension:0.4}]},
        options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>isPercent?` ${c.raw}%`:' '+formatRp(c.raw)}}},scales:{x:{grid:{display:false},ticks:{font:{size:9},color:'#94a3b8'}},y:{grid:{color:'#f1f5f9'},ticks:{font:{size:9},color:'#94a3b8',callback:v=>isPercent?v+'%':formatRp(v)}}}}
    });

    const statsEl=document.getElementById('insightStats');
    if(statsEl){
        const nz=data.values.filter(v=>v>0);
        const total=data.values.reduce((s,v)=>s+v,0);
        const avg=nz.length>0?total/nz.length:0;
        const max=Math.max(...data.values);
        statsEl.innerHTML=`
            <div style="font-size:.75rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">${data.year}</div>
            <div style="margin-bottom:10px;"><div style="font-size:.75rem;color:var(--text-muted)">Total</div><div style="font-size:1rem;font-weight:700">${isPercent?avg.toFixed(2)+'%':formatRp(total)}</div></div>
            <div style="margin-bottom:10px;"><div style="font-size:.75rem;color:var(--text-muted)">Rata-rata/bulan</div><div style="font-size:.9rem;font-weight:600">${isPercent?avg.toFixed(2)+'%':formatRp(avg)}</div></div>
            <div><div style="font-size:.75rem;color:var(--text-muted)">Tertinggi</div><div style="font-size:.9rem;font-weight:600;color:var(--primary)">${isPercent?max+'%':formatRp(max)}</div></div>`;
    }
}

/* ============================================================
   HELPERS
   ============================================================ */
function updatePag(key,current,last,total,count){
    const info=document.getElementById(`info-${key}`);
    if(info)info.textContent=`${total===0?0:(current-1)*count+1}–${Math.min(current*count,total)} of ${total}`;
    const prev=document.getElementById(`prev-${key}`),next=document.getElementById(`next-${key}`);
    if(prev)prev.disabled=current<=1; if(next)next.disabled=current>=last;
}

function changeYear(year){_state.year=parseInt(year);loadAll();}
function nextPage(key){ if(key==='pengajuan')loadOnlineRequests(_state.pengajuanPage+1); if(key==='due')loadDueThisWeek(_state.duePage+1); }
function prevPage(key){ if(key==='pengajuan'&&_state.pengajuanPage>1)loadOnlineRequests(_state.pengajuanPage-1); if(key==='due'&&_state.duePage>1)loadDueThisWeek(_state.duePage-1); }

/* ============================================================
   LOAD ALL
   ============================================================ */
function loadAll(){
    loadSummary();
    loadFinancial();
    loadAnalytics();
    loadOnlineRequests(1);
    loadDueThisWeek(1);
    loadAlerts();
    loadOverdueTable();
    loadSetoranWajib();
}

/* ── Close modal on backdrop ─────────────────────────────────── */
document.addEventListener('click',e=>{
    if(e.target.id==='modalApproveReject')document.getElementById('modalApproveReject').classList.remove('open');
});

window.dashboard={toggleInsight,closeInsight,changeYear,nextPage,prevPage,loadFinancial};
window.dashApprove=dashApprove;

document.addEventListener('DOMContentLoaded',loadAll);