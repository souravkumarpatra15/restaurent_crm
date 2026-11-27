<?php $this->extend('layouts/pos_layout'); $this->section('content'); ?>
<?php
$sym = $restaurant['currency_symbol'] ?? '₹';
$typeIcons = ['dine_in'=>'fa-chair','takeaway'=>'fa-bag-shopping','delivery'=>'fa-motorcycle','counter'=>'fa-store'];
$typeLabels = ['dine_in'=>'Dine-In','takeaway'=>'Takeaway','delivery'=>'Delivery','counter'=>'Counter'];
$kitchenClr = ['draft'=>'#64748B','pending'=>'#F59E0B','confirmed'=>'#3B82F6','preparing'=>'#8B5CF6','ready'=>'#22C55E','served'=>'#10B981','dispatched'=>'#06B6D4'];
$payClr = ['unpaid'=>'#DC2626','partial'=>'#D97706','paid'=>'#16A34A','refunded'=>'#64748B'];
?>
<style>
  .ro-wrap{max-width:1100px;margin:0 auto;padding:1rem 1rem 2rem;font-family:var(--font,inherit)}
  .ro-head{display:flex;align-items:center;gap:.6rem;margin-bottom:.9rem}
  .ro-back{width:38px;height:38px;border-radius:50%;border:none;background:#0F172A;color:#fff;display:flex;align-items:center;justify-content:center;text-decoration:none;flex-shrink:0}
  .ro-title{font-weight:900;font-size:1.15rem;color:#0F172A;letter-spacing:-.02em}
  .ro-sub{font-size:.72rem;color:#94A3B8;font-weight:600}
  .ro-spacer{flex:1}
  .ro-count{background:#FFF0EB;color:#FD5A01;font-weight:900;font-size:.78rem;padding:.3rem .7rem;border-radius:20px}
  .ro-filters{display:flex;gap:.4rem;overflow-x:auto;scrollbar-width:none;padding-bottom:.6rem;margin-bottom:.6rem}
  .ro-filters::-webkit-scrollbar{display:none}
  .ro-chip{flex:0 0 auto;padding:.5rem .9rem;border-radius:20px;border:1.5px solid #E2E8F0;background:#fff;color:#475569;font-weight:800;font-size:.78rem;cursor:pointer;white-space:nowrap}
  .ro-chip.active{background:#0F172A;color:#fff;border-color:#0F172A}
  .ro-search{display:flex;align-items:center;gap:.5rem;background:#fff;border:1.5px solid #E2E8F0;border-radius:12px;padding:.55rem .8rem;margin-bottom:.9rem}
  .ro-search input{flex:1;border:none;outline:none;font-family:inherit;font-size:.85rem;color:#0F172A;background:transparent}
  .ro-list{display:flex;flex-direction:column;gap:.6rem}
  .ro-card{background:#fff;border:1.5px solid #E2E8F0;border-radius:14px;padding:.8rem .9rem;display:flex;align-items:center;gap:.7rem}
  .ro-card:hover{border-color:#FD5A01}
  .ro-ic{width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;background:#FFF0EB;color:#FD5A01}
  .ro-main{flex:1;min-width:0}
  .ro-id{font-weight:900;font-size:.9rem;color:#0F172A;display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
  .ro-meta{font-size:.7rem;color:#94A3B8;margin-top:.15rem;display:flex;gap:.5rem;flex-wrap:wrap}
  .ro-badges{display:flex;gap:.35rem;flex-wrap:wrap;margin-top:.35rem}
  .ro-badge{font-size:.58rem;font-weight:900;letter-spacing:.04em;text-transform:uppercase;padding:.16rem .45rem;border-radius:7px;color:#fff}
  .ro-money{text-align:right;flex-shrink:0;min-width:92px}
  .ro-total{font-weight:900;font-size:.95rem;color:#0F172A}
  .ro-due{font-size:.68rem;font-weight:800;margin-top:.1rem}
  .ro-acts{display:flex;gap:.35rem;flex-shrink:0}
  .ro-btn{padding:.4rem .65rem;border-radius:9px;font-size:.72rem;font-weight:800;text-decoration:none;cursor:pointer;border:1.5px solid #E2E8F0;background:#fff;color:#334155;display:inline-flex;align-items:center;gap:.3rem}
  .ro-btn.pay{background:#16A34A;color:#fff;border-color:#16A34A}
  .ro-btn.open{background:#0F172A;color:#fff;border-color:#0F172A}
  .ro-empty{text-align:center;padding:3rem 1rem;color:#94A3B8}
  /* collect modal */
  .ro-modal{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:600;display:none;align-items:flex-end;justify-content:center}
  .ro-modal.on{display:flex}
  .ro-sheet{background:#F8FAFC;border-radius:22px 22px 0 0;width:100%;max-width:460px;max-height:92vh;display:flex;flex-direction:column}
  .ro-sheet-h{padding:1rem 1.2rem .6rem;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between}
  .ro-sheet-b{padding:1rem 1.2rem;overflow-y:auto}
  .ro-sheet-f{padding:.8rem 1.2rem;border-top:1px solid #E2E8F0;display:flex;gap:.5rem}
  .ro-fld{margin-bottom:.8rem}
  .ro-fld label{display:block;font-size:.72rem;font-weight:800;color:#64748B;margin-bottom:.3rem}
  .ro-fld input,.ro-fld select{width:100%;padding:.65rem;border:1.5px solid #E2E8F0;border-radius:10px;font-family:inherit;font-size:.9rem;color:#0F172A;background:#fff}
  .ro-duebox{background:#FFF0EB;border:1.5px solid #FD5A01;border-radius:12px;padding:.7rem .85rem;margin-bottom:.9rem;display:flex;justify-content:space-between;align-items:center}
  .ro-duebox b{color:#FD5A01;font-size:1.05rem}
  @media(min-width:720px){.ro-card{padding:1rem 1.1rem}}
</style>

<div class="ro-wrap">
  <div class="ro-head">
    <a href="<?= base_url('pos') ?>" class="ro-back"><i class="fa fa-arrow-left"></i></a>
    <div>
      <div class="ro-title">Running Orders</div>
      <div class="ro-sub">All open orders · kitchen &amp; payment tracked separately</div>
    </div>
    <div class="ro-spacer"></div>
    <span class="ro-count" id="roCount">0</span>
  </div>

  <div class="ro-filters" id="roFilters">
    <?php foreach ($types as $k => $label): ?>
      <button class="ro-chip <?= $k==='all'?'active':'' ?>" data-type="<?= $k ?>" onclick="roSetType('<?= $k ?>')"><?= esc($label) ?></button>
    <?php endforeach; ?>
  </div>

  <div class="ro-search">
    <i class="fa fa-magnifying-glass" style="color:#94A3B8"></i>
    <input type="text" id="roSearch" placeholder="Search order no, customer or phone…" oninput="roSearch()">
  </div>

  <div class="ro-list" id="roList">
    <div class="ro-empty"><i class="fa fa-spinner fa-spin fa-2x" style="margin-bottom:.6rem;display:block"></i>Loading orders…</div>
  </div>
</div>

<!-- Collect payment modal -->
<div class="ro-modal" id="roModal" onclick="if(event.target===this)roCloseModal()">
  <div class="ro-sheet">
    <div class="ro-sheet-h">
      <div><div style="font-weight:900;color:#0F172A">Collect Payment</div><div class="ro-sub" id="roModalOrder"></div></div>
      <button onclick="roCloseModal()" style="width:34px;height:34px;border-radius:10px;border:none;background:#F1F5F9;color:#64748B;font-size:.9rem;cursor:pointer"><i class="fa fa-times"></i></button>
    </div>
    <div class="ro-sheet-b">
      <div class="ro-duebox"><span style="font-weight:700;color:#7C2D12;font-size:.82rem">Remaining Due</span><b id="roModalDue"><?= $sym ?>0</b></div>
      <div class="ro-fld">
        <label>Payment Method</label>
        <select id="roModalMethod">
          <option value="cash">Cash</option>
          <option value="upi">UPI</option>
          <option value="card">Card</option>
          <option value="wallet">Wallet</option>
          <option value="online">Online</option>
          <option value="credit">Credit</option>
        </select>
      </div>
      <div class="ro-fld">
        <label>Amount to Collect</label>
        <input type="number" id="roModalAmount" inputmode="decimal" oninput="roCalcChange()">
      </div>
      <div style="display:flex;gap:.4rem;margin-bottom:.8rem">
        <button class="ro-btn" onclick="roSetAmount('full')">Full (<?= $sym ?><span id="roFullLbl">0</span>)</button>
        <button class="ro-btn" onclick="roSetAmount('half')">Half</button>
      </div>
      <div style="font-size:.7rem;color:#94A3B8;line-height:1.5">Partial payments keep the order open in Running Orders. The order is closed &amp; invoiced only when the balance reaches zero.</div>
    </div>
    <div class="ro-sheet-f">
      <button class="ro-btn" onclick="roCloseModal()" style="flex:1;justify-content:center">Cancel</button>
      <button class="ro-btn pay" id="roConfirmPay" onclick="roConfirmPay()" style="flex:2;justify-content:center"><i class="fa fa-check"></i> Confirm</button>
    </div>
  </div>
</div>

<div id="roToast" style="display:none;position:fixed;left:50%;bottom:28px;transform:translateX(-50%);z-index:9999;background:#0F172A;color:#fff;padding:.7rem 1.1rem;border-radius:12px;font-weight:800;font-size:.82rem;box-shadow:0 10px 30px rgba(0,0,0,.25);max-width:90vw"></div>
<script>
function roToast(msg,type){
  const el=document.getElementById('roToast');
  el.textContent=msg;
  el.style.background = type==='error' ? '#DC2626' : (type==='warn' ? '#D97706' : '#16A34A');
  el.style.display='block';
  clearTimeout(window._roToastT);
  window._roToastT=setTimeout(()=>{ el.style.display='none'; }, 3200);
}
const RO_BASE = '<?= base_url() ?>';
const RO_SYM  = '<?= $sym ?>';
const RO_CN   = document.querySelector('meta[name="csrf-token"]')?.dataset.name || 'csrf';
const RO_CT   = document.querySelector('meta[name="csrf-token"]')?.content || '';
const RO_TYPE_ICONS = <?= json_encode($typeIcons) ?>;
const RO_TYPE_LABELS = <?= json_encode($typeLabels) ?>;
const RO_KITCHEN_CLR = <?= json_encode($kitchenClr) ?>;
const RO_PAY_CLR = <?= json_encode($payClr) ?>;
let roType = 'all', roTimer = null, roCurrent = null;

function roSetType(t){
  roType = t;
  document.querySelectorAll('#roFilters .ro-chip').forEach(c=>c.classList.toggle('active', c.dataset.type===t));
  roLoad();
}
let roSearchTimer=null;
function roSearch(){ clearTimeout(roSearchTimer); roSearchTimer=setTimeout(roLoad, 250); }

function roPost(url, data){
  return fetch(url,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:new URLSearchParams({[RO_CN]:RO_CT,...data})}).then(r=>r.json());
}

async function roLoad(){
  try{
    const q = document.getElementById('roSearch').value.trim();
    const url = RO_BASE+'pos/running-orders/data?type='+encodeURIComponent(roType)+'&search='+encodeURIComponent(q);
    const r = await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json());
    roRender(r.orders||[]);
  }catch(e){
    document.getElementById('roList').innerHTML = '<div class="ro-empty"><i class="fa fa-triangle-exclamation" style="color:#EF4444"></i><br>Could not load orders</div>';
  }
}

function roRender(orders){
  const list = document.getElementById('roList');
  document.getElementById('roCount').textContent = orders.length;
  if(!orders.length){
    list.innerHTML = '<div class="ro-empty"><i class="fa fa-receipt" style="font-size:2.4rem;margin-bottom:.6rem;display:block"></i>No open orders'+(roType!=='all'?' for '+RO_TYPE_LABELS[roType]:'')+'.</div>';
    return;
  }
  list.innerHTML = orders.map(o=>{
    const typeLabel = RO_TYPE_LABELS[o.order_type] || o.order_type;
    const ref = o.order_type==='dine_in' ? (o.table_number?('Table '+o.table_number):'—')
              : o.order_type==='delivery' ? (o.delivery_status?('Delivery · '+o.delivery_status.replace(/_/g,' ')):'Delivery')
              : (o.order_number);
    const paid = parseFloat(o.paid_sum||0);
    const due = parseFloat(o.due||0);
    const kClr = RO_KITCHEN_CLR[o.status]||'#64748B';
    const pClr = RO_PAY_CLR[o.payment_status]||'#DC2626';
    const payLabel = o.payment_status==='partial' ? 'Partial' : (o.payment_status.charAt(0).toUpperCase()+o.payment_status.slice(1));
    const canPay = o.payment_status!=='paid' && due>0;
    return `
    <div class="ro-card">
      <div class="ro-ic"><i class="fa ${RO_TYPE_ICONS[o.order_type]||'fa-utensils'}"></i></div>
      <div class="ro-main">
        <div class="ro-id">${o.order_number}
          <span class="ro-badge" style="background:${kClr}">${o.status}</span>
          <span class="ro-badge" style="background:${pClr}">${payLabel}</span>
        </div>
        <div class="ro-meta"><span>${typeLabel}</span><span>·</span><span>${ref}</span>${o.customer_name?('<span>·</span><span>'+o.customer_name+'</span>'):''}<span>·</span><span>${o.time_ago}</span></div>
      </div>
      <div class="ro-money">
        <div class="ro-total">${RO_SYM}${o.total_amount}</div>
        <div class="ro-due" style="color:${due>0?'#DC2626':'#16A34A'}">${due>0?('Due '+RO_SYM+due):'Settled'}</div>
      </div>
      <div class="ro-acts">
        <a href="${RO_BASE}pos/order/${o.id}" class="ro-btn open"><i class="fa fa-arrow-up-right-from-square"></i> Open</a>
        ${canPay?('<button class="ro-btn pay" onclick="roOpenModal('+o.id+', \''+o.order_number+'\', '+due+')"><i class="fa fa-cash-register"></i> Collect</button>'):''}
      </div>
    </div>`;
  }).join('');
}

// ── Collect payment modal ──
function roOpenModal(id, num, due){
  roCurrent = {id, due};
  document.getElementById('roModalOrder').textContent = num;
  document.getElementById('roModalDue').textContent = RO_SYM + due;
  document.getElementById('roFullLbl').textContent = due;
  const amt = document.getElementById('roModalAmount');
  amt.value = due; amt.max = due;
  document.getElementById('roModal').classList.add('on');
}
function roCloseModal(){ document.getElementById('roModal').classList.remove('on'); roCurrent=null; }
function roSetAmount(kind){
  const amt = document.getElementById('roModalAmount');
  if(!roCurrent) return;
  amt.value = kind==='full' ? roCurrent.due : Math.round(roCurrent.due/2*100)/100;
  roCalcChange();
}
function roCalcChange(){ /* partial allowed — no change calc needed */ }

async function roConfirmPay(){
  if(!roCurrent) return;
  const amt = parseFloat(document.getElementById('roModalAmount').value)||0;
  if(amt<=0){ roToast('Enter an amount greater than zero','error'); return; }
  const method = document.getElementById('roModalMethod').value;
  const btn = document.getElementById('roConfirmPay');
  btn.disabled=true; btn.innerHTML='<i class="fa fa-spinner fa-spin"></i> Processing…';
  try{
    const d = await roPost(RO_BASE+'pos/order/checkout', { order_id: roCurrent.id, payments: JSON.stringify([{method, amount: amt, status:'completed'}]) });
    if(d.success){
      if(d.finalized){
        if(d.bill_slip_url){ try{ window.open(d.bill_slip_url+'?autoprint=1','bill_slip','width=380,height=750,scrollbars=yes'); }catch(e){} }
        roToast('Payment complete. Invoice '+(d.invoice_number||'')+' — order closed.','success');
      } else {
        roToast('Partial payment recorded. Remaining due: '+RO_SYM+(d.remaining||0)+'. Order stays open.','success');
      }
      roCloseModal(); roLoad();
    } else {
      roToast(d.message||'Payment failed','error');
    }
  }catch(e){ roToast('Something went wrong','error'); }
  finally{ btn.disabled=false; btn.innerHTML='<i class="fa fa-check"></i> Confirm'; }
}

// auto-refresh
roTimer = setInterval(()=>{ if(!document.hidden && !document.getElementById('roModal').classList.contains('on')) roLoad(); }, 12000);
roLoad();
</script>
<?php $this->endSection(); ?>