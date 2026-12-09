<x-app-layout>
@php
    $projectOptions = $projects->mapWithKeys(fn ($p) => [$p->id => $p->project_name.($p->customer ? ' - '.$p->customer->name : '')]);
@endphp

<div class="sim-plts px-4 sm:px-6 lg:px-8">
    <style>
    .sim-plts{--bg:transparent;--card:#ffffff;--ink:#0f1a2e;--mut:#5a6478;--line:#e4e2da;--co:#1746d1;--co2:#e8eefc;--sun:#ffc21a;--sun2:#fff4d1;--ok:#0b7a4b;color:#0f1a2e;font:16px/1.55 "Plus Jakarta Sans",system-ui,sans-serif;color-scheme:light}
    .dark .sim-plts{--card:#121d31;--ink:#eef2f8;--mut:#9aa6bb;--line:#24314a;--co:#6c93ff;--co2:#1a2a4d;--sun2:#3a3115;--ok:#4fd69a;color:#eef2f8;color-scheme:dark}
    .sim-plts,.sim-plts *{box-sizing:border-box;min-width:0}
    .sim-plts h1,.sim-plts h2,.sim-plts h3{line-height:1.1;text-wrap:balance;margin:0;color:var(--ink)}
    .sim-plts .band{padding:clamp(24px,4vw,56px) max(5vw,16px)}.sim-plts .wrap{max-width:1240px;margin:0 auto}
    .sim-plts .btn{font:inherit;font-weight:700;min-height:46px;padding:10px 20px;border-radius:12px;border:1.5px solid var(--co);background:var(--co);color:#fff;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px;justify-content:center}
    .sim-plts .btn.ghost{background:transparent;color:var(--co)}
    .sim-plts .btn.sun{background:var(--sun);border-color:var(--sun);color:#1b1400}
    .sim-plts .btn:focus-visible,.sim-plts input:focus-visible,.sim-plts select:focus-visible,.sim-plts label.opt:focus-within{outline:3px solid var(--sun);outline-offset:2px}
    .sim-plts .mut{color:var(--mut)}.sim-plts .small{font-size:14px}
    .sim-plts input,.sim-plts select{font:inherit;font-size:16px;width:100%;min-height:46px;padding:10px 12px;border-radius:10px;border:1.5px solid var(--line);background:var(--card);color:var(--ink)}
    .sim-plts .top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:22px}
    .sim-plts .brand{font-weight:800;font-size:18px;display:flex;gap:10px;align-items:center;color:var(--ink)}
    .sim-plts .brand i{width:28px;height:28px;border-radius:8px;background:var(--co);display:grid;place-items:center}
    .sim-plts .hero{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:clamp(20px,3vw,40px);align-items:start}
    .sim-plts h1{font-size:clamp(30px,4.2vw,46px);font-weight:800;margin-bottom:10px;color:var(--ink)}
    .sim-plts .card{background:var(--card);border:1px solid var(--line);border-radius:20px;padding:clamp(18px,2.4vw,28px)}
    .sim-plts .prog{display:flex;gap:6px;margin:4px 0 18px}.sim-plts .prog b{flex:1;height:6px;border-radius:6px;background:var(--line)}.sim-plts .prog b.on{background:var(--co)}
    .sim-plts .step{display:none}.sim-plts .step.on{display:block;animation:simfi .35s ease}@keyframes simfi{from{opacity:0;transform:translateY(6px)}}
    .sim-plts .step h2{font-size:22px;margin-bottom:6px;color:var(--ink)}.sim-plts .step>p{margin:0 0 16px;color:var(--mut)}
    .sim-plts .opts{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:10px;margin-bottom:14px}
    .sim-plts label.opt{display:block;border:1.5px solid var(--line);border-radius:14px;padding:12px 14px;cursor:pointer;background:var(--card)}
    .sim-plts label.opt input{position:absolute;opacity:0;width:1px;height:1px}.sim-plts label.opt b{display:block;color:var(--ink)}.sim-plts label.opt span{font-size:14px;color:var(--mut)}
    .sim-plts label.opt:has(input:checked){border-color:var(--co);background:var(--co2)}
    .sim-plts .fld{margin-bottom:14px}.sim-plts .fld>label{display:block;font-weight:600;margin-bottom:6px;color:var(--ink)}
    .sim-plts .nav{display:flex;gap:10px;justify-content:space-between;flex-wrap:wrap;margin-top:8px}
    .sim-plts .tabs{display:flex;gap:6px;background:var(--co2);padding:4px;border-radius:12px;margin-bottom:14px}.sim-plts .tabs button{flex:1;font:inherit;font-weight:600;min-height:42px;border:0;border-radius:9px;background:transparent;color:var(--ink);cursor:pointer}.sim-plts .tabs button.on{background:var(--card);box-shadow:0 1px 4px #0002}
    .sim-plts .note{background:var(--sun2);border-radius:12px;padding:10px 14px;font-size:14px;margin:0 0 14px;color:var(--ink)}
    .sim-plts .scene{position:sticky;top:16px}
    .sim-plts .live{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:12px}.sim-plts .live div{flex:1 1 90px}.sim-plts .live b{display:block;font-size:clamp(22px,3vw,30px);font-weight:800;white-space:nowrap;color:var(--ink)}.sim-plts .live span{font-size:13px;color:var(--mut)}
    .sim-plts #hasil{background:var(--co2)}
    .sim-plts .rh{display:flex;justify-content:space-between;align-items:end;gap:16px;flex-wrap:wrap;margin-bottom:22px}
    .sim-plts .rh h2{font-size:clamp(28px,3.6vw,42px);font-weight:800;color:var(--ink)}
    .sim-plts .pill{display:inline-block;background:var(--co);color:#fff;font-weight:700;font-size:14px;padding:4px 12px;border-radius:99px;margin-bottom:10px}
    .sim-plts .g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
    .sim-plts .k b{display:block;font-size:clamp(30px,3.6vw,40px);font-weight:800;line-height:1.1;margin:4px 0;white-space:nowrap;color:var(--ink)}.sim-plts .k p{margin:6px 0 0;font-size:15px;color:var(--mut)}
    .sim-plts .g2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;margin-top:14px}
    .sim-plts .money b{font-size:clamp(26px,3vw,34px);font-weight:800;white-space:nowrap;color:var(--ink)}
    .sim-plts .row{display:flex;justify-content:space-between;gap:10px;padding:9px 0;border-top:1px solid var(--line);font-size:15px;color:var(--ink)}.sim-plts .row:first-of-type{border-top:0}.sim-plts .row span:last-child{font-weight:700;white-space:nowrap;text-align:right}
    .sim-plts .fig{position:relative;min-height:260px}.sim-plts .fig>svg{position:absolute;inset:0;width:100%;height:100%}
    .sim-plts .leg{display:flex;gap:16px;flex-wrap:wrap;font-size:14px;margin-top:8px;color:var(--ink)}.sim-plts .leg i{display:inline-block;width:14px;height:10px;border-radius:3px;margin-right:6px;vertical-align:middle}
    .sim-plts .tips{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:14px}.sim-plts .tips h3{font-size:17px;margin-bottom:6px}.sim-plts .tips p{margin:0;font-size:15px;color:var(--mut)}
    .sim-plts .disc{font-size:13px;color:var(--mut);margin-top:18px;max-width:90ch}
    .sim-plts .sim-save{margin-top:14px}.sim-plts .sim-save h3{font-size:20px}.sim-plts .sim-save-form{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-top:12px}.sim-plts .sim-save-form .glide-select-root{min-width:260px;flex:1 1 260px}
    .sim-plts footer{padding:24px max(5vw,16px);font-size:14px;color:var(--mut);display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
    .sim-plts footer button{font:inherit;background:none;border:0;color:var(--mut);text-decoration:underline;cursor:pointer;min-height:44px}
    .sim-plts #adm{position:fixed;inset:0;background:#0008;display:none;padding:16px;z-index:1300;overflow:auto}.sim-plts #adm.on{display:block}
    .sim-plts #adm .card{max-width:760px;margin:0 auto}
    .sim-plts #adm h3{font-size:17px;margin:18px 0 8px;color:var(--ink)}.sim-plts .ag{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:10px}
    .sim-plts .ag label{font-size:13px;font-weight:600;display:block;color:var(--ink)}.sim-plts .ag input{margin-top:4px}
    .sim-plts textarea{width:100%;min-height:120px;font:13px/1.4 ui-monospace,monospace;padding:10px;border-radius:10px;border:1.5px solid var(--line);background:var(--card);color:var(--ink)}
    @media(max-width:860px){.sim-plts .hero{grid-template-columns:minmax(0,1fr)}.sim-plts .scene{position:static;order:-1}}
    @media(max-width:760px){.sim-plts .g3,.sim-plts .g2,.sim-plts .tips{grid-template-columns:minmax(0,1fr)}}
    @media (prefers-reduced-motion:reduce){.sim-plts *,.sim-plts *::before,.sim-plts *::after{animation:none!important;transition:none!important}}
    </style>

    <div class="top" style="margin-top:8px">
        <div class="flex flex-wrap items-center gap-3">
            <x-back-button href="{{ route('teknisi.sizing-projects.index') }}" />
            <div class="brand"><i><svg width="16" height="16" viewBox="0 0 16 16"><circle cx="8" cy="8" r="4" fill="#ffc21a"/></svg></i>3DY <span class="mut" style="font-weight:500">· Simulasi Sizing PLTS</span></div>
        </div>
        <button class="btn ghost" id="demo" type="button">{{ __('Gunakan Contoh Kasus') }}</button>
    </div>

    <div class="wrap hero">
        <div>
            <h1>{{ __('Berapa PLTS yang sesuai untuk kebutuhan proyek?') }}</h1>
            <p class="mut" style="margin:0 0 20px;max-width:60ch">{{ __('Jawab 6 pertanyaan singkat. Kami siapkan rekomendasi Off-Grid atau Hybrid lengkap dengan perkiraan biaya, tanpa istilah yang bikin pusing.') }}</p>
            <form class="card" id="wiz" novalidate>
                <div class="prog" id="prog"></div>

                <div class="step on" data-s="0">
                    <h2>{{ __('Berapa pemakaian listriknya?') }}</h2><p class="mut">{{ __('Cukup pakai tagihan bulan lalu. Kalau sudah tahu kebutuhan hariannya, isi langsung.') }}</p>
                    <div class="tabs" role="tablist"><button type="button" class="on" data-m="bill">{{ __('Dari tagihan PLN') }}</button><button type="button" data-m="kwh">{{ __('Saya tahu kWh/hari') }}</button></div>
                    <div class="fld" id="fBill"><label for="bill">{{ __('Tagihan listrik per bulan (Rp)') }}</label><input id="bill" inputmode="numeric" placeholder="{{ __('contoh: 600.000') }}"></div>
                    <div class="fld" id="fKwh" hidden><label for="kwh">{{ __('Kebutuhan energi harian (kWh per hari)') }}</label><input id="kwh" inputmode="decimal" placeholder="{{ __('contoh: 12') }}"></div>
                    <div class="fld"><label for="kva">{{ __('Daya meteran PLN') }}</label><select id="kva"></select></div>
                    <p class="note" id="eHint" hidden></p>
                </div>

                <div class="step" data-s="1">
                    <h2>{{ __('Kapan listrik paling banyak dipakai?') }}</h2><p class="mut">{{ __('Ini menentukan seberapa besar baterai yang dibutuhkan untuk malam hari.') }}</p>
                    <div class="opts" id="oNight"></div>
                    <div class="fld"><label for="night">{{ __('Porsi pemakaian malam') }}: <span id="nightV">50%</span></label><input type="range" id="night" min="10" max="90" step="5" value="50" style="padding:0;min-height:36px"></div>
                </div>

                <div class="step" data-s="2">
                    <h2>{{ __('Apa tujuan utama pasang PLTS?') }}</h2><p class="mut">{{ __('Tujuan menentukan jenis sistem yang kami sarankan.') }}</p>
                    <div class="opts" id="oGoal"></div>
                </div>

                <div class="step" data-s="3">
                    <h2>{{ __('Di mana panel akan dipasang?') }}</h2><p class="mut">{{ __('Tidak harus pasti sekarang — tim kami bisa survei.') }}</p>
                    <div class="opts" id="oSpace"></div>
                </div>

                <div class="step" data-s="4">
                    <h2>{{ __('Saat listrik padam, apa yang harus tetap menyala?') }}</h2><p class="mut">{{ __('Dan jenis baterai yang diinginkan.') }}</p>
                    <div class="opts" id="oPrio"></div>
                    <div class="opts" id="oBat"></div>
                </div>

                <div class="step" data-s="5">
                    <h2>{{ __('Sedikit lagi') }}</h2><p class="mut">{{ __('Opsional — membantu tim kami menyapa Anda dengan tepat.') }}</p>
                    <div class="fld"><label for="nama">{{ __('Nama panggilan') }}</label><input id="nama" autocomplete="given-name" placeholder="{{ __('contoh: Pak Budi') }}"></div>
                    <div class="fld"><label for="kota">{{ __('Kota / kabupaten lokasi pasang') }}</label><input id="kota" placeholder="{{ __('contoh: Bantul') }}"></div>
                </div>

                <div class="nav"><button type="button" class="btn ghost" id="back">{{ __('Kembali') }}</button><button type="button" class="btn" id="next">{{ __('Lanjut') }}</button></div>
                <p class="small mut" id="err" role="alert" style="margin:10px 0 0;min-height:1.2em"></p>
            </form>
        </div>

        <aside class="scene card" aria-label="{{ __('Gambaran sistem') }}">
            <div class="plts-house3d">
                <svg id="art" viewBox="0 0 420 300" width="100%" role="img" aria-label="{{ __('Rumah dengan panel surya dan baterai') }}"></svg>
                <div id="pltsHouse3d" data-plts-house-3d data-panels="3" data-batteries="0" data-inverters="1" data-grid="1" data-space="dak" hidden></div>
            </div>
            <p class="small mut" style="margin:6px 0 0" data-plts-3d-hint hidden>{{ __('Drag to rotate, scroll to zoom') }}</p>
            <div class="live" id="live"><div><span>{{ __('Panel surya') }}</span><b>—</b></div><div><span>{{ __('Baterai') }}</span><b>—</b></div><div><span>{{ __('Inverter') }}</span><b>—</b></div></div>
            <p class="small mut" style="margin:10px 0 0" id="liveNote">{{ __('Gambar ini ikut menyesuaikan jawaban Anda.') }}</p>
        </aside>
    </div>

    <div class="band" id="hasil" hidden><div class="wrap">
        <div id="res"></div>

        <div class="card sim-save">
            <h3>{{ __('Simpan ke Sizing Project') }}</h3>
            <p class="small mut" style="margin:6px 0 0">{{ __('Pilih project untuk menyimpan hasil simulasi ini ke daftar Sizing.') }}</p>
            @can('manage-technician')
            <form method="POST" action="{{ route('teknisi.sizing-projects.simulasi.store') }}" class="sim-save-form" id="simSaveForm">
                @csrf
                <input type="hidden" name="simulation_type" value="plts">
                <input type="hidden" name="simulation_data" id="simData">
                <x-glide-select name="project_id" :options="$projectOptions" size="field" :empty-label="__('Select project...')" required />
                <button type="submit" class="btn">{{ __('Simpan ke Sizing') }}</button>
            </form>
            @else
            <p class="small mut">{{ __('Hasil ini bisa disimpan oleh Kepala Teknisi.') }}</p>
            @endcan
        </div>
    </div></div>

    @can('manage-technician')
    <footer><span>{{ __('© 3DY · Simulasi Sizing PLTS') }}</span><button type="button" id="admOpen">{{ __('Pengaturan') }}</button></footer>
    <div id="adm" role="dialog" aria-modal="true" aria-label="{{ __('Pengaturan') }}"><div class="card">
        <div class="rh" style="margin:0"><h2 style="font-size:24px">{{ __('Pengaturan') }}</h2><button class="btn ghost" type="button" id="admClose">{{ __('Tutup') }}</button></div>
        <p class="small mut" style="margin-top:10px">{{ __('Ubah tarif dan harga komponen. "Simpan" berlaku di browser ini.') }}</p>
        <div id="admF"></div>
        <h3>{{ __('JSON konfigurasi') }}</h3><textarea id="admJ" spellcheck="false"></textarea>
        <div class="nav" style="margin-top:12px"><button class="btn" type="button" id="admSave">{{ __('Simpan') }}</button><button class="btn ghost" type="button" id="admCopy">{{ __('Salin JSON') }}</button><button class="btn ghost" type="button" id="admReset">{{ __('Kembalikan default') }}</button></div>
        <p class="small mut" id="admMsg"></p>
    </div></div>
    @endcan

    <script>
    (function () {
    "use strict";
    const DEFAULT={
        teknis:{PR:0.9,HSP:3.5,faktorSLA:2,faktorLithium:1.25,dodSLA:0.5,dodLithium:0.9,rasioPVkeInverter:1.3,luasPerPanel_m2:2.6},
        panel:{wp:550,hargaPerWp:4000},
        baterai:{lithiumModul_kWh:2.56,hargaLithium_per_kWh:2700000,slaModul_kWh:1.2,slaPerString:4,hargaSLA_per_kWh:1800000},
        inverter:[{kw:1.5,harga:5500000},{kw:3.6,harga:9000000},{kw:5,harga:12500000},{kw:6,harga:15000000},{kw:8,harga:21000000},{kw:10,harga:27000000},{kw:12,harga:33000000}],
        bosPersen:20, rentangBawah:-10, rentangAtas:15, pajakTagihanPersen:0, gensetRp_per_kWh:6000,
        tarif:[{id:"450s",label:"450 VA (subsidi)",va:450,rp:415},{id:"900s",label:"900 VA (subsidi)",va:900,rp:605},{id:"900",label:"900 VA (non-subsidi)",va:900,rp:1352},{id:"1300",label:"1.300 VA",va:1300,rp:1444.70},{id:"2200",label:"2.200 VA",va:2200,rp:1444.70},{id:"3500",label:"3.500 VA",va:3500,rp:1699.53},{id:"4400",label:"4.400 VA",va:4400,rp:1699.53},{id:"5500",label:"5.500 VA",va:5500,rp:1699.53},{id:"6600",label:"6.600 VA",va:6600,rp:1699.53},{id:"7700",label:"7.700 VA",va:7700,rp:1699.53},{id:"11000",label:"11.000 VA",va:11000,rp:1699.53},{id:"none",label:"Tidak ada / belum ada PLN",va:0,rp:0}],
        profil:{siang:30,seimbang:50,malam:70},
        bebanPrioritas_W:{esensial:300,menengah:800,semua:0.6},
        kontak:{waKonsultasi:""},
        tarifBerlaku:"Tarif PLN Triwulan IV-2026"
    };
    let C; const LS="3dy_plts_cfg";
    const load=()=>{try{const s=localStorage.getItem(LS);C=s?Object.assign(structuredClone(DEFAULT),JSON.parse(s)):structuredClone(DEFAULT)}catch(e){C=structuredClone(DEFAULT)}};load();

    const $=s=>document.querySelector(s);
    const esc=v=>String(v).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
    const rp=n=>"Rp "+Math.round(n).toLocaleString("id-ID");
    const jt=n=>n>=1e9?"Rp "+(n/1e9).toLocaleString("id-ID",{maximumFractionDigits:2})+" M":"Rp "+(n/1e6).toLocaleString("id-ID",{maximumFractionDigits:n<1e7?1:0})+" juta";
    const f1=n=>n.toLocaleString("id-ID",{maximumFractionDigits:1});
    const num=s=>parseFloat(String(s).replace(/\./g,"").replace(",","."))||0;

    const S={m:"bill",bill:"",kwh:"",kva:"2200",night:50,goal:"hybrid",space:"dak",prio:"esensial",bat:"lithium"};
    const OPT={
        oNight:[["siang","Dominan siang","Kantor, toko siang, rumah yang ramai siang"],["seimbang","Seimbang","Rumah tangga pada umumnya"],["malam","Dominan malam","Kafe, warung malam, rumah kosong siang"]],
        oGoal:[["hybrid","Hemat tagihan","Tetap tersambung PLN, tagihan turun (Hybrid)"],["offgrid","Mandiri / minim PLN","Lokasi tanpa PLN atau sering padam (Off-Grid)"],["kombinasi","Hemat + anti padam","Hybrid dengan cadangan saat PLN padam"]],
        oSpace:[["genteng","Atap genteng/seng","Perlu rangka dudukan"],["dak","Dak beton","Paling mudah dipasang"],["lahan","Lahan / halaman","Pakai rangka berdiri"],["survei","Belum tahu","Minta survei lokasi"]],
        oPrio:[["esensial","Yang penting saja","Lampu, kulkas, WiFi, charger"],["menengah","Sebagian besar","Ditambah TV, pompa air, kipas"],["semua","Hampir semua","Termasuk AC/alat dapur listrik"]],
        oBat:[["lithium","Lithium (LiFePO4)","Awet 8-10 tahun, minim perawatan"],["sla","AKI (SLA/VRLA)","Modal awal lebih rendah, umur 2-3 tahun"],["bantu","Bantu pilihkan","Kami sarankan yang paling pas"]]
    };
    const KEY={oNight:"nightP",oGoal:"goal",oSpace:"space",oPrio:"prio",oBat:"bat"};
    for(const id in OPT){$("#"+id).innerHTML=OPT[id].map(([v,b,s])=>`<label class="opt"><input type="radio" name="${id}" value="${v}"><b>${b}</b><span>${s}</span></label>`).join("")}
    const fillKva=()=>{$("#kva").innerHTML=C.tarif.map(t=>`<option value="${esc(t.id)}">${esc(t.label)}</option>`).join("");$("#kva").value=S.kva};fillKva();

    const setRadios=()=>{$(`[name=oGoal][value=${S.goal}]`).checked=true;$(`[name=oSpace][value=${S.space}]`).checked=true;$(`[name=oPrio][value=${S.prio}]`).checked=true;$(`[name=oBat][value=${S.bat}]`).checked=true;
        const p=Object.entries(C.profil).find(([k,v])=>v==S.night);document.querySelectorAll("[name=oNight]").forEach(r=>r.checked=p&&r.value==p[0]);$("#night").value=S.night;$("#nightV").textContent=S.night+"%"};
    setRadios();

    function calc(){
        const T=C.tarif.find(t=>t.id==S.kva)||C.tarif[0], K=C.teknis;
        let EH=0,kwhBulan=0;
        if(S.m=="bill"){const b=num(S.bill);if(T.rp>0){kwhBulan=b/(T.rp*(1+C.pajakTagihanPersen/100));EH=kwhBulan/30}}
        else{EH=num(S.kwh);kwhBulan=EH*30}
        if(!(EH>0))return null;
        const m=S.night/100, sys=(S.goal=="offgrid"||T.va==0)?"Off-Grid":"Hybrid";
        const bat=S.bat=="bantu"?"lithium":S.bat;
        const EPV=EH/K.PR, WPraw=EPV/K.HSP*1000;
        const nPanel=Math.max(1,Math.ceil(WPraw/C.panel.wp)), WP=nPanel*C.panel.wp;
        let EBat=EPV*1000*(bat=="sla"?K.faktorSLA:K.faktorLithium)*m;
        const naik1C=EBat<WP; if(naik1C)EBat=WP;
        let modKWh,nMod; if(bat=="sla"){const s=C.baterai.slaModul_kWh*C.baterai.slaPerString;nMod=Math.ceil(EBat/1000/s);modKWh=s}else{modKWh=C.baterai.lithiumModul_kWh;nMod=Math.ceil(EBat/1000/modKWh)}
        const batKWh=nMod*modKWh;
        const prioW=S.prio=="semua"?Math.max(800,(T.va||EH*1000/5)*C.bebanPrioritas_W.semua):C.bebanPrioritas_W[S.prio];
        const needW=Math.max(T.va||0,WP/K.rasioPVkeInverter,prioW*1.25,T.va?0:EH*1000/6);
        const inv=[...C.inverter].sort((a,b)=>a.kw-b.kw); let pick=inv.find(i=>i.kw*1000>=needW),nInv=1;
        if(!pick){pick=inv[inv.length-1];nInv=Math.ceil(needW/(pick.kw*1000))}
        const cPV=WP*C.panel.hargaPerWp, cBat=batKWh*(bat=="sla"?C.baterai.hargaSLA_per_kWh:C.baterai.hargaLithium_per_kWh), cInv=pick.harga*nInv;
        const sub=cPV+cBat+cInv, tot=sub*(1+C.bosPersen/100);
        const hasil_kWh=WP/1000*K.HSP*K.PR, pakaiBulan=Math.min(hasil_kWh*30,kwhBulan||hasil_kWh*30);
        const hemat=T.rp>0?pakaiBulan*T.rp:pakaiBulan*C.gensetRp_per_kWh;
        const backupH=batKWh*1000*(bat=="sla"?K.dodSLA:K.dodLithium)/prioW;
        return {T,EH,kwhBulan,m,sys,bat,WP,nPanel,batKWh,nMod,modKWh,naik1C,inv:pick.kw,nInv,cost:tot,lo:tot*(1+C.rentangBawah/100),hi:tot*(1+C.rentangAtas/100),hemat,genset:T.rp==0,payback:tot/(hemat*12),backupH,prioW,area:nPanel*K.luasPerPanel_m2,hasil_kWh};
    }

    function art(r){
        const n=r?Math.min(r.nPanel,12):3, b=r?Math.min(r.nMod,8):2, glow=r?1:.55;
        let p="";for(let i=0;i<n;i++){const c=i%6,row=Math.floor(i/6);p+=`<g transform="translate(${118+c*26-row*10},${96+row*22}) skewX(-28)"><rect width="24" height="19" rx="2" fill="#1746d1"/><path d="M0 9.5h24M8 0v19M16 0v19" stroke="#8fb0ff" stroke-width=".8"/></g>`}
        let bt="";for(let i=0;i<b;i++)bt+=`<rect x="${324}" y="${246-i*12}" width="46" height="10" rx="2" fill="${r&&r.bat=="sla"?"#6b7280":"#0b7a4b"}"/>`;
        const house3d=document.getElementById('pltsHouse3d');
        const house3dReady=!!(house3d&&house3d.dataset.ready==='1'&&window.Plts3D);
        if(house3dReady)window.Plts3D.update(house3d,{panels:r?r.nPanel:3,batteries:r?r.nMod:0,inverters:r?r.nInv:1,grid:r?r.sys!=="Off-Grid":true,space:S.space});
        if(!house3dReady)$("#art").innerHTML=`<defs><radialGradient id="sg"><stop offset="0" stop-color="#ffd84d"/><stop offset="1" stop-color="#ffc21a" stop-opacity="0"/></radialGradient></defs>
        <circle cx="360" cy="58" r="${46*glow+20}" fill="url(#sg)" opacity=".7"/><circle cx="360" cy="58" r="24" fill="#ffc21a"/>
        <path d="M30 262h380" stroke="currentColor" stroke-opacity=".2" stroke-width="2"/>
        <path d="M70 160L160 72h110l70 88z" fill="#c9562b"/><path d="M160 72l-90 88h270" fill="none" stroke="#9a3f1e" stroke-width="2"/>
        ${p}
        <rect x="88" y="160" width="232" height="102" fill="#f2efe6" stroke="#d8d3c4"/><rect x="118" y="186" width="44" height="36" fill="#bfd4ff"/><rect x="246" y="186" width="44" height="36" fill="#bfd4ff"/><rect x="184" y="198" width="40" height="64" fill="#7a4a2e"/>
        <rect x="318" y="${246-b*12-6}" width="58" height="${b*12+22}" rx="6" fill="none" stroke="currentColor" stroke-opacity=".35"/>${bt}
        <rect x="330" y="150" width="34" height="${r?30:24}" rx="4" fill="#1746d1"/><circle cx="347" cy="${r?165:162}" r="4" fill="#ffc21a"/>
        <path d="M320 170h-0M330 165h-10v20" stroke="#1746d1" stroke-width="2" fill="none"/>`;
        const L=$("#live").querySelectorAll("b");
        if(r){L[0].textContent=f1(r.WP/1000)+" kWp";L[1].textContent=f1(r.batKWh)+" kWh";L[2].textContent=(r.nInv>1?r.nInv+"×":"")+f1(r.inv)+" kW";$("#liveNote").textContent=`Perkiraan sementara · sistem ${r.sys}`}
    }

    let step=0;const steps=document.querySelectorAll(".step");
    $("#prog").innerHTML=[...steps].map(()=>"<b></b>").join("");
    function show(){steps.forEach((s,i)=>s.classList.toggle("on",i==step));$("#prog").querySelectorAll("b").forEach((b,i)=>b.classList.toggle("on",i<=step));
        $("#back").style.visibility=step?"visible":"hidden";$("#next").textContent=step==steps.length-1?"Lihat rekomendasi":"Lanjut";$("#err").textContent=""}
    show();
    function hint(){const T=C.tarif.find(t=>t.id==S.kva),h=$("#eHint");
        if(S.m=="bill"&&T&&T.rp==0){h.hidden=false;h.textContent="Tanpa PLN tidak ada tagihan — pilih \"Saya tahu kWh/hari\", atau isi perkiraan pemakaian harian. Tim kami bisa bantu menghitung dari daftar alat."}
        else{const r=calc();h.hidden=!r;if(r)h.textContent=`Perkiraan pemakaian Anda sekitar ${f1(r.EH)} kWh per hari.`}
        art(calc())}
    document.querySelectorAll(".tabs button").forEach(b=>b.onclick=()=>{S.m=b.dataset.m;document.querySelectorAll(".tabs button").forEach(x=>x.classList.toggle("on",x==b));$("#fBill").hidden=S.m!="bill";$("#fKwh").hidden=S.m=="bill";hint()});
    $("#bill").oninput=e=>{const d=e.target.value.replace(/\D/g,"");e.target.value=d?(+d).toLocaleString("id-ID"):"";S.bill=e.target.value;hint()};
    $("#kwh").oninput=e=>{S.kwh=e.target.value;hint()};
    $("#kva").onchange=e=>{S.kva=e.target.value;if(S.kva=="none"&&S.goal=="hybrid"){S.goal="offgrid";setRadios()}hint()};
    $("#wiz").addEventListener("change",e=>{const n=e.target.name;if(!KEY[n])return;
        if(n=="oNight"){S.night=C.profil[e.target.value];$("#night").value=S.night;$("#nightV").textContent=S.night+"%"}else S[KEY[n]]=e.target.value;art(calc())});
    $("#night").oninput=e=>{S.night=+e.target.value;$("#nightV").textContent=S.night+"%";setRadios();art(calc())};
    $("#back").onclick=()=>{if(step>0){step--;show()}};
    $("#next").onclick=()=>{if(step==0&&!calc()){$("#err").textContent="Isi tagihan bulanan atau kebutuhan kWh per hari dulu, ya.";return}
        if(step<steps.length-1){step++;show();return}result()};
    $("#demo").onclick=()=>{Object.assign(S,{m:"bill",bill:"600.000",kva:"2200",night:50,goal:"kombinasi",space:"dak",prio:"menengah",bat:"lithium"});
        $("#bill").value=S.bill;$("#kva").value=S.kva;$("#nama").value="Pak Budi";$("#kota").value="Bantul";document.querySelector(".tabs button").click();setRadios();saveState();step=steps.length-1;show();result(true)};

    function result(demo){
        const r=calc();if(!r)return;
        const nama=$("#nama").value.trim(),kota=$("#kota").value.trim();
        const batNama=r.bat=="sla"?"AKI SLA/VRLA":"Lithium LiFePO4",ruang=OPT.oSpace.find(o=>o[0]==S.space)[1],goalN=OPT.oGoal.find(o=>o[0]==S.goal)[1];
        const ringkas=`Panel ${f1(r.WP/1000)} kWp, baterai ${batNama} ${f1(r.batKWh)} kWh, inverter ${r.sys} ${r.nInv>1?r.nInv+"×":""}${f1(r.inv)} kW`;
        const msgK=`Halo 3DY, saya ${nama||"-"}${kota?" dari "+kota:""}. Saya sudah coba simulasi: ${ringkas} (sistem ${r.sys}, tujuan: ${goalN}, tempat pasang: ${ruang}). Kebutuhan ±${f1(r.EH)} kWh/hari, daya PLN ${r.T.label}. Saya ingin konsultasi/survei lokasi.`;
        const pb=r.payback, pbTxt=!isFinite(pb)?"—":pb<1?"< 1 tahun":"± "+f1(pb)+" tahun";
        const wa=(no,t)=>`https://wa.me/${encodeURIComponent(no)}?text=${encodeURIComponent(t)}`;
        const waCard=C.kontak.waKonsultasi?`<div class="card" style="margin-top:14px"><h3 style="font-size:20px">Konsultasi dengan tim 3DY</h3><p class="mut small" style="margin:6px 0 0">Tim kami survei lokasi dan kirim penawaran final sesuai hasil simulasi ini.</p><a class="btn" style="margin-top:12px" href="${esc(wa(C.kontak.waKonsultasi,msgK))}" target="_blank" rel="noopener">Konsultasi via WhatsApp</a></div>`:"";
        const tips=[
            ["Spesifikasi sudah saling cocok","Kapasitas panel, baterai, dan inverter dihitung sebagai satu kesatuan. Mengganti satu komponen dengan yang lebih kecil atau lebih murah tanpa hitung ulang adalah penyebab paling umum sistem \"boncos\"."],
            ["Baterai aman saat matahari terik",r.naik1C?"Kapasitas baterai sengaja dinaikkan sedikit di atas kebutuhan malam, supaya arus pengisian dari panel tetap di batas aman dan baterai lebih awet.":"Ukuran baterai sudah cukup besar untuk menampung pengisian dari panel saat siang terik tanpa membebani baterai."],
            ["Proteksi itu wajib, bukan tambahan","Pastikan ada pengaman (MCB/fuse DC & AC, SPD anti petir, grounding) dan kabel sesuai arus. Komponen ini sudah masuk dalam perkiraan biaya di atas."],
            ["Perawatan ringan, rutin",r.bat=="sla"?"Bersihkan panel tiap 1-2 bulan, cek kekencangan baut terminal, dan jangan kuras AKI di bawah separuh kapasitas. AKI umumnya perlu diganti tiap 2-3 tahun.":"Bersihkan panel tiap 1-2 bulan dan pantau data harian di aplikasi inverter. Baterai Lithium nyaris bebas perawatan dengan umur 8-10 tahun."]];
        $("#res").innerHTML=`
        <div class="rh"><div><span class="pill">Rekomendasi ${r.sys}</span><h2>${nama?esc(nama)+", ini":"Ini"} sistem yang pas untuk proyek Anda</h2></div>
        <button class="btn ghost" type="button" id="ulang">Ubah jawaban</button></div>
        ${demo?'<p class="note">Ini hasil dari contoh kasus: rumah 2.200 VA, tagihan Rp 600.000/bulan, pemakaian seimbang siang-malam.</p>':""}
        <div class="g3">
        <div class="card k"><span class="mut">Panel surya</span><b>${f1(r.WP/1000)} kWp</b><p>${r.nPanel} panel × ${C.panel.wp} Wp · butuh ruang ± ${Math.ceil(r.area)} m² (${esc(ruang.toLowerCase())})</p></div>
        <div class="card k"><span class="mut">Baterai ${batNama}</span><b>${f1(r.batKWh)} kWh</b><p>${r.nMod} ${r.bat=="sla"?"rangkaian AKI":"modul"} · cadangan ± ${f1(r.backupH)} jam untuk beban penting (${r.prioW>=1000?f1(r.prioW/1000)+" kW":Math.round(r.prioW)+" W"})</p></div>
        <div class="card k"><span class="mut">Inverter ${r.sys}</span><b>${r.nInv>1?r.nInv+" × ":""}${f1(r.inv)} kW</b><p>${r.sys=="Hybrid"?"Mengatur panel, baterai, dan PLN otomatis — PLN jadi cadangan.":"Berdiri sendiri tanpa PLN, bisa ditambah genset bila perlu."}</p></div>
        </div>
        <div class="g2">
        <div class="card money"><span class="mut">Perkiraan anggaran (terpasang)</span><br><b>${jt(r.lo)} – ${jt(r.hi)}</b>
            <div style="margin-top:10px"><div class="row"><span>Termasuk</span><span>panel, baterai, inverter, rangka, proteksi, instalasi</span></div>
            <div class="row"><span>Energi dari matahari</span><span>± ${f1(r.hasil_kWh)} kWh/hari</span></div></div></div>
        <div class="card money"><span class="mut">${r.genset?"Gambaran penghematan vs genset":"Gambaran penghematan tagihan"}</span><br><b>± ${jt(r.hemat)}/bulan</b>
            <div style="margin-top:10px"><div class="row"><span>Per tahun</span><span>± ${jt(r.hemat*12)}</span></div>
            <div class="row"><span>Perkiraan balik modal</span><span>${pbTxt}</span></div>
            ${r.genset?`<div class="row"><span>Pembanding</span><span>BBM genset ± ${rp(C.gensetRp_per_kWh)}/kWh</span></div>`:`<div class="row"><span>Tarif acuan</span><span>${esc(r.T.label)} · ${rp(r.T.rp)}/kWh</span></div>`}</div></div>
        </div>
        <div class="card" style="margin-top:14px"><h3 style="font-size:20px;margin-bottom:4px">Gambaran sehari bersama PLTS</h3>
        <p class="mut small" style="margin:0 0 6px">Siang hari panel menyalakan beban sambil mengisi baterai. Malam hari baterai yang bekerja${r.sys=="Hybrid"?", PLN tinggal cadangan":""}.</p>
        <div class="fig"><svg id="day" aria-label="Grafik produksi panel dan pemakaian dalam 24 jam"></svg></div>
        <div class="leg"><span><i style="background:var(--sun)"></i>Listrik dari panel</span><span><i style="background:var(--co)"></i>Pemakaian Anda</span><span><i style="background:#0b7a4b;opacity:.5"></i>Disuplai baterai</span></div></div>
        <h2 style="font-size:26px;margin:32px 0 0">Supaya tidak boncos & mudah dirawat</h2>
        <div class="tips">${tips.map(t=>`<div class="card"><h3>${t[0]}</h3><p>${t[1]}</p></div>`).join("")}</div>
        ${waCard}
        <p class="disc">Hasil simulasi ini adalah estimasi awal perencanaan berdasarkan data yang Anda isi dan asumsi umum (rata-rata penyinaran, harga komponen, ${esc(C.tarifBerlaku)}). Kapasitas, harga, dan penghematan final ditentukan setelah survei/konsultasi teknis.</p>`;
        $("#hasil").hidden=false;$("#ulang").onclick=()=>{step=0;show();$("#wiz").scrollIntoView({behavior:"smooth"})};

        // Siapkan payload simpan ke Sizing Project.
        const specs=`Sistem ${r.sys}\nPanel ${f1(r.WP/1000)} kWp (${r.nPanel} × ${C.panel.wp} Wp)\nBaterai ${batNama} ${f1(r.batKWh)} kWh\nInverter ${r.nInv>1?r.nInv+" × ":""}${f1(r.inv)} kW\nBiaya estimasi ${jt(r.lo)} - ${jt(r.hi)}\nPenghematan ± ${jt(r.hemat)}/bulan\nBalik modal ${pbTxt}\nRuang ± ${Math.ceil(r.area)} m²`;
        $("#simData").value=JSON.stringify({
            system:r.sys,
            battery_type:batNama,
            panel_kwp:f1(r.WP/1000)+" kWp",
            panel_count:r.nPanel,
            panel_wp:C.panel.wp,
            panel_location:S.space,
            panel_location_label:ruang,
            battery_kwh:f1(r.batKWh)+" kWh",
            battery_modules:r.nMod,
            inverter_kw:f1(r.inv)+" kW",
            inverter_count:r.nInv,
            cost_range:jt(r.lo)+" - "+jt(r.hi),
            savings_monthly:"± "+jt(r.hemat)+"/bulan",
            payback:pbTxt,
            area_m2:Math.ceil(r.area)+" m²",
            daily_kwh:f1(r.hasil_kWh)+" kWh/hari",
            summary:ringkas,
            specs:specs
        });
        day(r);$("#hasil").scrollIntoView({behavior:"smooth"});
    }

    let dayR=null;const dayRO=new ResizeObserver(()=>dayR&&day(dayR));
    function day(r){dayR=r;const s=$("#day");if(!s)return;dayRO.observe(s);
        const W=s.clientWidth,H=s.clientHeight,pl=W<520?28:40,pb=26,pt=10,iw=W-pl-8,ih=H-pb-pt;
        const pv=[],ld=[];let sp=0;
        for(let h=0;h<=24;h+=.25){const v=h>6&&h<18?Math.exp(-((h-12)**2)/(2*2.3**2)):0;pv.push(v);sp+=v*.25}
        const eDay=r.EH*(1-r.m),eNight=r.EH*r.m;
        for(let h=0;h<=24;h+=.25){const d=h>=6&&h<18;const w=d?eDay/12*(1+.25*Math.sin((h-6)/12*Math.PI)):eNight/12*(h>=18&&h<23?1.4:.55);ld.push(w)}
        const sc=r.hasil_kWh/sp;const P=pv.map(v=>v*sc);const mx=Math.max(...P,...ld)*1.1;
        const X=i=>pl+i/96*iw,Y=v=>pt+ih-v/mx*ih;
        const line=a=>a.map((v,i)=>(i?"L":"M")+X(i).toFixed(1)+" "+Y(v).toFixed(1)).join("");
        const area=a=>line(a)+`L${X(96)} ${Y(0)}L${X(0)} ${Y(0)}Z`;
        const bat=ld.map((v,i)=>Math.max(0,v-P[i]));
        let ax="";for(let h=0;h<=24;h+=W<520?6:3)ax+=`<text x="${X(h*4)}" y="${H-6}" font-size="12" text-anchor="middle" fill="currentColor" opacity=".6">${String(h).padStart(2,"0")}.00</text>`;
        const yt=W<520?"":[.5,1].map(f=>`<text x="${pl-6}" y="${Y(mx*f/1.1)+4}" font-size="11" text-anchor="end" fill="currentColor" opacity=".55">${f1(mx*f/1.1)}</text><path d="M${pl} ${Y(mx*f/1.1)}H${W-8}" stroke="currentColor" stroke-opacity=".08"/>`).join("");
        s.innerHTML=`${yt}<path d="${area(P)}" fill="#ffc21a" opacity=".55"/><path d="${area(bat)}" fill="#0b7a4b" opacity=".35"/><path d="${line(ld)}" fill="none" stroke="var(--co)" stroke-width="2.5"/><path d="M${pl} ${Y(0)}H${W-8}" stroke="currentColor" stroke-opacity=".3"/>${ax}${W<520?"":`<text x="${pl}" y="${pt+10}" font-size="11" fill="currentColor" opacity=".55">kW</text>`}`;
    }

    const AF=[["teknis.PR","Performance Ratio (0-1)"],["teknis.HSP","Jam matahari puncak (HSP)"],["teknis.faktorSLA","Faktor baterai AKI SLA"],["teknis.faktorLithium","Faktor baterai Lithium"],["teknis.rasioPVkeInverter","Rasio maks. PV ke inverter"],["panel.wp","Daya per panel (Wp)"],["panel.hargaPerWp","Harga panel+rangka per Wp (Rp)"],["baterai.lithiumModul_kWh","Modul Lithium (kWh)"],["baterai.hargaLithium_per_kWh","Harga Lithium per kWh (Rp)"],["baterai.slaModul_kWh","AKI per unit (kWh)"],["baterai.slaPerString","Jumlah AKI per rangkaian"],["baterai.hargaSLA_per_kWh","Harga AKI per kWh (Rp)"],["bosPersen","Instalasi & proteksi (% dari komponen)"],["rentangBawah","Rentang bawah biaya (%)"],["rentangAtas","Rentang atas biaya (%)"],["pajakTagihanPersen","Pajak/biaya di tagihan (%)"],["gensetRp_per_kWh","Biaya genset per kWh (Rp)"],["profil.siang","% malam: dominan siang"],["profil.seimbang","% malam: seimbang"],["profil.malam","% malam: dominan malam"],["kontak.waKonsultasi","WhatsApp konsultasi (62…)"],["tarifBerlaku","Label periode tarif"]];
    const get=p=>p.split(".").reduce((o,k)=>o[k],C);const put=(p,v)=>{const k=p.split("."),l=k.pop();k.reduce((o,x)=>o[x],C)[l]=v};
    function admFill(){$("#admF").innerHTML=`<div class="ag">${AF.map(([p,l])=>`<label>${l}<input data-p="${p}" value="${esc(get(p))}"></label>`).join("")}</div><p class="small mut" style="margin-top:10px">Tarif PLN dan daftar inverter (kW & harga) diubah lewat JSON di bawah.</p>`;$("#admJ").value=JSON.stringify(C,null,1)}
    const admOpenBtn=$("#admOpen");
    if(admOpenBtn){
        admOpenBtn.onclick=()=>{$("#adm").classList.add("on");admFill()};
        $("#admF").addEventListener("input",e=>{const p=e.target.dataset.p;if(!p)return;const old=get(p);put(p,typeof old=="number"?num(e.target.value.replace(".",",")):e.target.value);$("#admJ").value=JSON.stringify(C,null,1)});
        $("#admClose").onclick=()=>$("#adm").classList.remove("on");
        $("#admSave").onclick=()=>{try{C=JSON.parse($("#admJ").value);try{localStorage.setItem(LS,JSON.stringify(C))}catch(e){}fillKva();admFill();hint();if(!$("#hasil").hidden)result();$("#admMsg").textContent="Tersimpan di browser ini."}catch(e){$("#admMsg").textContent="JSON tidak valid: "+e.message}};
        $("#admCopy").onclick=async()=>{try{await navigator.clipboard.writeText($("#admJ").value);$("#admMsg").textContent="JSON disalin."}catch(e){$("#admJ").select();$("#admMsg").textContent="Tekan Ctrl/Cmd+C untuk menyalin."}};
        $("#admReset").onclick=()=>{try{localStorage.removeItem(LS)}catch(e){}C=structuredClone(DEFAULT);fillKva();admFill();hint();$("#admMsg").textContent="Kembali ke pengaturan bawaan."};
        addEventListener("keydown",e=>{if(e.key=="Escape")$("#adm").classList.remove("on")});
    }

    // Simpan jawaban di browser ini supaya setelah refresh gambar 3D dan
    // angkanya tidak kembali kosong.
    const ST="3dy_plts_state";
    const saveState=()=>{try{localStorage.setItem(ST,JSON.stringify({S,nama:$("#nama").value,kota:$("#kota").value}))}catch(e){}};
    function restoreState(){
        try{
            const raw=localStorage.getItem(ST);if(!raw)return false;
            const saved=JSON.parse(raw);if(!saved||!saved.S)return false;
            Object.assign(S,saved.S);
            $("#nama").value=saved.nama||"";$("#kota").value=saved.kota||"";
            if(S.bill)$("#bill").value=S.bill;
            if(S.kwh)$("#kwh").value=S.kwh;
            $("#kva").value=S.kva;
            document.querySelectorAll(".tabs button").forEach(b=>b.classList.toggle("on",b.dataset.m===S.m));
            $("#fBill").hidden=S.m!=="bill";$("#fKwh").hidden=S.m==="bill";
            setRadios();
            return true;
        }catch(e){return false}
    }
    $("#wiz").addEventListener("input",saveState);
    $("#wiz").addEventListener("change",saveState);
    window.addEventListener("plts3d:ready",()=>art(calc()));

    if(!restoreState())art(null);else hint();
    })();
    </script>
    @include('teknisi.sizing-projects._plts-house-3d-script')
</div>
</x-app-layout>
