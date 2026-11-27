<?php $this->extend('layouts/pos_layout'); $this->section('content'); ?>
<?php
$sym       = $restaurant['currency_symbol'] ?? '₹';
$addToId   = $add_to_order_id ?? 0;
$addToOrder= $existing_order ?? null;
$taxType = $restaurant['tax_type'] ?? 'exclusive';
$svcPct  = (float)($restaurant['service_charge_percent'] ?? 0);
$typeIcons = ['dine_in'=>'fa-chair','takeaway'=>'fa-bag-shopping','delivery'=>'fa-motorcycle','counter'=>'fa-store'];
?>
<style>
/* Rider dispatch panel (delivery orders) */
.success-card.disp{max-width:430px;text-align:left;padding:1.4rem 1.2rem}
.success-card.disp .success-title,.success-card.disp .success-anim{text-align:center}
.disp-status{border-radius:12px;padding:.75rem .85rem;font-size:.85rem;line-height:1.55;margin-bottom:.7rem}
.disp-rider{display:flex;align-items:center;gap:.55rem;padding:.55rem .65rem;border:1.5px solid var(--border);border-radius:12px;margin-bottom:.45rem}
</style>

<!-- ═══ TOP BAR ═══ -->
<div class="posbar">
  <a href="<?= base_url('pos') ?>" class="posbar-back"><i class="fa fa-arrow-left"></i></a>
  <div class="posbar-info">
    <div class="posbar-title">
      <i class="fa <?= $typeIcons[$order_type] ?? 'fa-utensils' ?>"></i>
      <?= strtoupper(str_replace('_',' ',$order_type)) ?>
      <?php if ($table): ?><span style="opacity:.5;font-weight:500"> · T<?= esc($table['table_number']) ?></span><?php endif; ?>
    </div>
    <div class="posbar-branch"><?= esc($branch['name'] ?? '') ?></div>
  </div>
  <div class="posbar-actions">
    <div class="posbar-clock" id="pbclock"></div>
    <a href="<?= base_url('pos/kitchen') ?>" class="posbar-btn" title="Kitchen"><i class="fa fa-fire-burner"></i></a>
    <a href="<?= base_url('admin/dashboard') ?>" class="posbar-btn" title="Dashboard"><i class="fa fa-gauge-high"></i></a>
  </div>
</div>

<?php if ($addToId): ?>
<!-- ADD ROUND BANNER -->
<div style="background:linear-gradient(90deg,#6D28D9,#7C3AED);color:#fff;padding:.6rem 1rem;display:flex;align-items:center;gap:.625rem;font-size:.82rem;font-weight:700;flex-shrink:0">
  <i class="fa fa-circle-plus" style="font-size:1rem"></i>
  <span>Adding Round to Order <strong>#<?= esc($addToOrder['order_number'] ?? $addToId) ?></strong></span>
  <span style="margin-left:auto;opacity:.7;font-weight:500">Items will be added to existing order</span>
</div>
<?php endif; ?>

<!-- ═══ POS ROOT ═══ -->
<div class="pos-root">

  <!-- ─── LEFT: Menu ─── -->
  <div class="pos-menu">
    <!-- Search -->
    <div class="menu-search-bar">
      <div class="menu-search-box">
        <i class="fa fa-search"></i>
        <input class="menu-search-input" id="msearch" type="text" placeholder="Search items..." autocomplete="off" autocorrect="off">
      </div>
      <button class="menu-search-clear" id="msearchClear" onclick="clearSearch()"><i class="fa fa-times"></i></button>
      <div class="order-type-chip">
        <i class="fa <?= $typeIcons[$order_type] ?? 'fa-utensils' ?>"></i>
        <?= ucfirst(str_replace('_',' ',$order_type)) ?>
      </div>
    </div>
    <!-- Categories -->
    <div class="cat-scroll" id="catScroll">
      <button class="cat-pill on" data-cat="all">All <span class="cat-pill-n">(<?= array_sum(array_map(fn($c)=>count($c['items']),$categories)) ?>)</span></button>
      <?php foreach ($categories as $cat): if(empty($cat['items']))continue; ?>
      <button class="cat-pill" data-cat="<?= $cat['id'] ?>"><?= esc($cat['name']) ?> <span class="cat-pill-n">(<?= count($cat['items']) ?>)</span></button>
      <?php endforeach; ?>
    </div>
    <!-- Grid -->
    <div class="menu-grid" id="mgrid">
      <?php foreach ($categories as $cat): foreach ($cat['items'] as $item): ?>
      <div class="mcard <?= $item['is_active']?'':'off' ?>"
           data-id="<?= $item['id'] ?>"
           data-nm="<?= esc(strtolower($item['name'])) ?>"
           data-cat="<?= $cat['id'] ?>"
           data-type="<?= $item['item_type'] ?>"
           data-price="<?= $item['base_price'] ?>"
           data-tax="<?= $item['tax_percent'] ?>"
           data-vars='<?= htmlspecialchars(json_encode($item['variants']??[]),ENT_QUOTES) ?>'
           data-adds='<?= htmlspecialchars(json_encode($item['addon_groups']??[]),ENT_QUOTES) ?>'
           onclick="handleItem(this)">
        <div class="mcard-img">
          <?php if(!empty($item['image'])): ?>
          <img src="<?= base_url('images/uploads/'.$item['image']) ?>" loading="lazy" alt="<?= esc($item['name']) ?>">
          <?php else: ?><div class="mcard-emoji">🍽</div><?php endif; ?>
          <div class="food-dot <?= in_array($item['item_type'],['veg','vegan'])?'veg':'nonveg' ?>"></div>
          <?php if($item['is_bestseller']): ?><span class="mcard-tag best">🔥 BEST</span><?php endif; ?>
          <?php if($item['is_recommended']&&!$item['is_bestseller']): ?><span class="mcard-tag rec">⭐</span><?php endif; ?>
        </div>
        <div class="mcard-body">
          <div class="mcard-name"><?= esc($item['name']) ?></div>
          <div class="mcard-price"><?= $sym ?><?= number_format($item['base_price'],2) ?></div>
        </div>
      </div>
      <?php endforeach; endforeach; ?>
      <?php if(empty($categories)): ?>
      <div style="grid-column:1/-1;text-align:center;padding:3rem;color:var(--text-m)">
        <div style="font-size:3rem;margin-bottom:1rem">🍽</div>
        <p>No menu items yet.<br><a href="<?= base_url('admin/menu/items/create') ?>" style="color:var(--primary)">Add items</a></p>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ─── RIGHT: Cart (Desktop) ─── -->
  <div class="pos-cart">
    <div class="cart-hdr">
      <div class="cart-hdr-title">
        <i class="fa fa-cart-shopping" style="color:var(--primary)"></i>
        Order
        <span class="cart-badge" id="cartBadge">0</span>
      </div>
      <button class="cart-hdr-clear" onclick="clearCart()" title="Clear cart"><i class="fa fa-trash"></i></button>
    </div>
    <div class="cart-chips">
      <button class="chip" id="chipCustomer" onclick="openSheet('sCustomer')"><i class="fa fa-user-plus"></i> Customer</button>
      <?php if($order_type==='dine_in'): ?>
      <button class="chip" id="chipGuests" onclick="openSheet('sGuests')"><i class="fa fa-users"></i> <span id="guestsChipTxt">1 Guest</span></button>
      <?php endif; ?>
      <?php if($order_type==='delivery'): ?>
      <button class="chip" id="chipDling" onclick="openSheet('sDling')"><i class="fa fa-location-dot"></i> <span id="dlingChipTxt">Delivery info</span></button>
      <?php endif; ?>
      <button class="chip" id="chipNote" onclick="openSheet('sNote')"><i class="fa fa-note-sticky"></i> Note</button>
    </div>
    <div id="cartBody">
      <div class="cart-empty" id="cartEmpty">
        <div class="cart-empty-icon"><i class="fa fa-cart-shopping"></i></div>
        <div class="cart-empty-hint">Tap any item<br>to add to order</div>
      </div>
    </div>
    <div class="disc-row">
      <select id="discType" onchange="calcDiscount()">
        <option value="">Discount</option>
        <option value="percent">% Off</option>
        <option value="flat">₹ Flat</option>
      </select>
      <input type="number" id="discVal" placeholder="0" min="0" oninput="calcDiscount()">
      <button class="disc-coupon-btn" onclick="redeemPoints()" title="Redeem Loyalty Points" style="background:#F5F3FF;color:#6366F1"><i class="fa fa-star"></i></button>
      <button class="disc-coupon-btn" onclick="openSheet('sCoupon')" title="Coupon"><i class="fa fa-ticket"></i></button>
    </div>
    <div class="cart-totals" id="cartTotals">
      <div class="trow"><span>Subtotal</span><span id="tSub"><?= $sym ?>0.00</span></div>
      <div class="trow disc" id="tDiscRow" style="display:none"><span>Discount</span><span id="tDisc">-<?= $sym ?>0.00</span></div>
      <div class="trow"><span>GST</span><span id="tTax"><?= $sym ?>0.00</span></div>
      <div class="trow" id="tSvcRow" style="display:none"><span>Service</span><span id="tSvc"><?= $sym ?>0.00</span></div>
      <?php if($order_type==='delivery'): ?>
      <div class="trow" id="tDlcRow" style="display:none"><span>Delivery</span><span id="tDlc"><?= $sym ?>0.00</span></div>
      <?php endif; ?>
      <div class="trow" id="tRndRow" style="display:none"><span>Round Off</span><span id="tRnd">0</span></div>
      <div class="trow grand"><span>TOTAL</span><span id="tTotal"><?= $sym ?>0.00</span></div>
    </div>
    <div class="cart-foot">
      <button class="btn-kot" id="btnKot" disabled onclick="doKot()"><i class="fa fa-fire-burner"></i> Send to Kitchen (KOT)</button>
      <button class="btn-pay" id="btnPay" disabled onclick="openSheet('sCheckout')">
        <i class="fa fa-cash-register"></i> Checkout &nbsp;<span id="payAmtChip"><?= $sym ?>0</span>
      </button>
    </div>
  </div>
</div>

<!-- ═══ MOBILE FAB ═══ -->
<button class="cart-fab" id="cartFab" style="display:none" onclick="openSheet('sCart')">
  <i class="fa fa-cart-shopping"></i>
  <span class="fab-badge" id="fabBadge">0</span>
</button>

<!-- ═══════════════════════════════════════
     BOTTOM SHEETS
═══════════════════════════════════════ -->

<!-- Variant / Addon Sheet -->
<div class="sheet-bg" id="bgVariant" onclick="closeBg('bgVariant','sVariant')"></div>
<div class="sheet" id="sVariant">
  <div class="sheet-pip"></div>
  <div class="sheet-hdr">
    <span class="sheet-title" id="sVariantTitle">Choose Options</span>
    <button class="sheet-x" onclick="closeSheet('sVariant','bgVariant')"><i class="fa fa-times"></i></button>
  </div>
  <div class="sheet-body" id="sVariantBody"></div>
  <div class="sheet-foot">
    <button onclick="closeSheet('sVariant','bgVariant')" style="flex:1;padding:.7rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);background:#fff;font-family:var(--font);font-weight:700;cursor:pointer;font-size:.875rem">Cancel</button>
    <button onclick="confirmVariant()" style="flex:2;padding:.7rem;border:none;border-radius:var(--radius-sm);background:var(--primary);color:#fff;font-family:var(--font);font-weight:800;cursor:pointer;font-size:.95rem"><i class="fa fa-plus"></i> Add to Order</button>
  </div>
</div>

<!-- Checkout Sheet -->
<div class="sheet-bg" id="bgCheckout" onclick="closeBg('bgCheckout','sCheckout')"></div>
<div class="sheet" id="sCheckout">
  <div class="sheet-pip"></div>
  <div class="sheet-hdr">
    <span class="sheet-title">💳 Collect Payment</span>
    <button class="sheet-x" onclick="closeSheet('sCheckout','bgCheckout')"><i class="fa fa-times"></i></button>
  </div>
  <div class="sheet-body">
    <div class="checkout-amt-box">
      <div class="checkout-amt-label">Total Amount Due</div>
      <div class="checkout-amt-val" id="coTotal"><?= $sym ?>0</div>
    </div>
    <div style="font-size:.72rem;font-weight:800;color:var(--text-m);text-transform:uppercase;letter-spacing:.06em;margin-bottom:.625rem">Payment Method</div>
    <div class="pay-grid" id="payGrid">
      <?php foreach(['cash'=>['💵','Cash'],'card'=>['💳','Card'],'upi'=>['📱','UPI'],'wallet'=>['👛','Wallet'],'online'=>['🌐','Online'],'credit'=>['📋','Credit']] as $k=>[$ic,$lb]): ?>
      <button class="pay-btn <?= $k==='cash'?'on':'' ?>" data-method="<?= $k ?>" onclick="selectPay(this)">
        <span class="pay-btn-icon"><?= $ic ?></span>
        <span class="pay-btn-label"><?= $lb ?></span>
      </button>
      <?php endforeach; ?>
    </div>
    <div class="amt-input-box" id="amtBox">
      <div class="amt-input-label">Amount Received</div>
      <input type="number" class="amt-input" id="payAmt" inputmode="decimal" oninput="calcChange()">
    </div>
    <div class="quick-btns" id="quickBtns">
      <button class="quick-btn" onclick="setAmt('exact')">Exact</button>
      <button class="quick-btn" onclick="setAmt(500)">₹500</button>
      <button class="quick-btn" onclick="setAmt(1000)">₹1,000</button>
      <button class="quick-btn" onclick="setAmt(2000)">₹2,000</button>
      <button class="quick-btn" onclick="setAmt(5000)">₹5,000</button>
    </div>
    <?php if (!empty($allow_split)): ?>
    <div style="text-align:center;margin-top:.625rem">
      <button id="btnSplitToggle" onclick="toggleSplit()" style="padding:.45rem .9rem;border:1.5px dashed var(--border);border-radius:10px;background:#fff;font-family:var(--font);font-weight:800;font-size:.75rem;color:var(--text-m);cursor:pointer">➕ Split Payment</button>
    </div>
    <div id="splitPanel" style="display:none;margin-top:.625rem">
      <div id="splitList" style="display:flex;flex-direction:column;gap:.4rem"></div>
      <button onclick="addSplitRow()" style="width:100%;margin-top:.5rem;padding:.55rem;border:1.5px dashed var(--border);border-radius:10px;background:#fff;font-family:var(--font);font-weight:800;font-size:.75rem;color:var(--text-m);cursor:pointer">+ Add another payment</button>
      <div id="splitRemain" style="margin-top:.5rem;font-size:.78rem;font-weight:800;text-align:center;color:var(--text-m)"></div>
    </div>
    <?php endif; ?>
    <div class="ref-box" id="refBox" style="display:none">
      <label>Reference / Transaction ID</label>
      <input type="text" id="payRef" placeholder="UPI ref · Card last 4 digits">
    </div>
    <div class="change-row" id="changeRow" style="display:none">
      <span class="change-row-label"><i class="fa fa-rotate-left"></i> Change to Return</span>
      <span class="change-row-val" id="changeVal"><?= $sym ?>0</span>
    </div>
    <div id="upiQrEntry" style="display:none;margin-top:.625rem">
      <?php if (!empty($upi_qr_enabled)): ?>
      <button onclick="showUpiQr()" style="width:100%;padding:.7rem;border:1.5px dashed var(--primary);border-radius:var(--radius-sm);background:var(--primary)14;color:var(--primary);font-family:var(--font);font-weight:900;font-size:.82rem;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.5rem">
        <i class="fa fa-qrcode"></i> Show UPI QR to Customer
      </button>
      <?php endif; ?>
    </div>
    <div id="upiQrBox" style="display:none;margin-top:.625rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);padding:1rem;display:none;flex-direction:column;align-items:center;gap:.5rem;background:#fff">
      <img id="upiQrImg" alt="UPI QR" style="width:180px;height:180px;image-rendering:pixelated;border-radius:8px">
      <div style="font-size:1.15rem;font-weight:900;color:var(--text)"><span id="upiQrAmt"></span></div>
      <div style="font-size:.72rem;color:var(--text-m);text-align:center;line-height:1.5">
        Scan with any UPI app<br><span id="upiQrVpa" style="font-weight:700"></span> · valid till <span id="upiQrExp"></span>
      </div>
      <div id="upiQrStatus" style="font-size:.78rem;font-weight:700;color:var(--text-m);text-align:center;min-height:1.1rem">⏳ Waiting for customer payment…</div>
      <div style="display:flex;gap:.5rem;width:100%;margin-top:.25rem">
        <button onclick="verifyUpi()" style="flex:1;padding:.6rem;border:1.5px solid var(--border);border-radius:10px;background:#fff;font-family:var(--font);font-weight:800;font-size:.78rem;cursor:pointer">✅ Verify Payment</button>
        <button onclick="showUpiQr()" style="flex:1;padding:.6rem;border:1.5px solid var(--border);border-radius:10px;background:#fff;font-family:var(--font);font-weight:800;font-size:.78rem;cursor:pointer"><i class="fa fa-rotate-right"></i> New QR</button>
      </div>
      <div style="font-size:.66rem;color:var(--text-m);text-align:center;line-height:1.4">Verify in your bank/merchant app after the customer pays — this marks the order paid &amp; prints the invoice.</div>
    </div>
  </div>
  <div class="sheet-foot">
    <button onclick="closeSheet('sCheckout','bgCheckout')" style="flex:1;padding:.75rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);background:#fff;font-family:var(--font);font-weight:700;cursor:pointer">Cancel</button>
    <button onclick="payLater()" style="flex:1.4;padding:.75rem;border:1.5px solid var(--warning,#F59E0B);border-radius:var(--radius-sm);background:#FFFBEB;color:#92400E;font-family:var(--font);font-weight:800;cursor:pointer;font-size:.9rem">
      <i class="fa fa-clock"></i> Pay Later
    </button>
    <button id="btnConfirmPay" onclick="processPayment()" style="flex:2;padding:.75rem;border:none;border-radius:var(--radius-sm);background:var(--success);color:#fff;font-family:var(--font);font-weight:900;cursor:pointer;font-size:.95rem">
      <i class="fa fa-check"></i> Pay Now
    </button>
  </div>
</div>

<!-- Mobile Cart Sheet -->
<div class="sheet-bg" id="bgCart" onclick="closeBg('bgCart','sCart')"></div>
<div class="sheet" id="sCart" style="max-height:92vh">
  <div class="sheet-pip"></div>
  <div class="cart-hdr" style="border-radius:0">
    <div class="cart-hdr-title"><i class="fa fa-cart-shopping" style="color:var(--primary)"></i> Order <span class="cart-badge" id="cartBadgeMob">0</span></div>
    <button class="sheet-x" onclick="closeSheet('sCart','bgCart')"><i class="fa fa-times"></i></button>
  </div>
  <div class="cart-chips">
    <button class="chip" onclick="closeSheet('sCart','bgCart');setTimeout(()=>openSheet('sCustomer'),200)"><i class="fa fa-user-plus"></i> Customer</button>
    <?php if($order_type==='dine_in'): ?>
    <button class="chip" onclick="closeSheet('sCart','bgCart');setTimeout(()=>openSheet('sGuests'),200)"><i class="fa fa-users"></i> Guests</button>
    <?php endif; ?>
    <button class="chip" onclick="closeSheet('sCart','bgCart');setTimeout(()=>openSheet('sNote'),200)"><i class="fa fa-note-sticky"></i> Note</button>
  </div>
  <div id="mCartBody" style="flex:1;overflow-y:auto"></div>
  <div class="disc-row">
    <select id="discTypeMob" onchange="calcDiscountMob()">
      <option value="">Discount</option>
      <option value="percent">% Off</option>
      <option value="flat">₹ Flat</option>
    </select>
    <input type="number" id="discValMob" placeholder="0" min="0" oninput="calcDiscountMob()">
  </div>
  <div class="cart-totals" id="mCartTotals" style="display:none"></div>
  <div class="cart-foot" style="padding-bottom:max(.7rem,env(safe-area-inset-bottom))">
    <button class="btn-kot" id="btnKotMob" disabled onclick="closeSheet('sCart','bgCart');setTimeout(doKot,200)"><i class="fa fa-fire-burner"></i> Send KOT to Kitchen</button>
    <button class="btn-pay" id="btnPayMob" disabled onclick="closeSheet('sCart','bgCart');setTimeout(()=>openSheet('sCheckout'),200)">
      <i class="fa fa-cash-register"></i> Checkout &nbsp;<span id="payAmtMob"><?= $sym ?>0</span>
    </button>
  </div>
</div>

<!-- Customer Sheet -->
<div class="sheet-bg" id="bgCustomer" onclick="closeBg('bgCustomer','sCustomer')"></div>
<div class="sheet" id="sCustomer">
  <div class="sheet-pip"></div>
  <div class="sheet-hdr">
    <span class="sheet-title"><i class="fa fa-user" style="color:var(--primary)"></i> Add Customer</span>
    <button class="sheet-x" onclick="closeSheet('sCustomer','bgCustomer')"><i class="fa fa-times"></i></button>
  </div>
  <div class="sheet-body">
    <div style="display:flex;gap:.5rem;margin-bottom:.875rem">
      <input type="tel" id="custSearch" inputmode="numeric" placeholder="Search by phone number..."
             style="flex:1;padding:.7rem .875rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:.9rem;outline:none;font-family:var(--font)">
      <button onclick="searchCust()" style="padding:.7rem 1rem;background:var(--primary);color:#fff;border:none;border-radius:var(--radius-sm);font-weight:800;cursor:pointer;font-size:.875rem"><i class="fa fa-search"></i></button>
    </div>
    <div id="custResult"></div>
    <div style="border-top:1px solid var(--border);padding-top:.875rem;margin-top:.25rem">
      <div style="font-size:.72rem;font-weight:800;color:var(--text-m);text-transform:uppercase;letter-spacing:.06em;margin-bottom:.6rem">Or Enter Manually</div>
      <div class="field-row">
        <div class="field-group"><label class="field-label">Name</label><input type="text" class="field-input" id="custName" placeholder="Customer name"></div>
        <div class="field-group"><label class="field-label">Phone</label><input type="tel" class="field-input" id="custPhone" inputmode="numeric" placeholder="Mobile number"></div>
      </div>
    </div>
  </div>
  <div class="sheet-foot">
    <button onclick="clearCust();closeSheet('sCustomer','bgCustomer')" style="flex:1;padding:.7rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);background:#fff;font-family:var(--font);font-weight:700;cursor:pointer">Clear</button>
    <button onclick="setCust()" style="flex:2;padding:.7rem;border:none;border-radius:var(--radius-sm);background:var(--primary);color:#fff;font-family:var(--font);font-weight:800;cursor:pointer;font-size:.95rem">Set Customer</button>
  </div>
</div>

<!-- Guests Sheet -->
<div class="sheet-bg" id="bgGuests" onclick="closeBg('bgGuests','sGuests')"></div>
<div class="sheet" id="sGuests" style="max-height:auto">
  <div class="sheet-pip"></div>
  <div class="sheet-hdr">
    <span class="sheet-title">No. of Guests</span>
    <button class="sheet-x" onclick="closeSheet('sGuests','bgGuests')"><i class="fa fa-times"></i></button>
  </div>
  <div class="sheet-body" style="text-align:center">
    <div class="guest-stepper">
      <button class="stepper-btn" onclick="changeGuests(-1)">−</button>
      <span class="stepper-val" id="guestNum">1</span>
      <button class="stepper-btn plus" onclick="changeGuests(1)">+</button>
    </div>
    <div style="color:var(--text-m);font-size:.85rem;margin-top:-.5rem">guests at this table</div>
  </div>
  <div class="sheet-foot">
    <button onclick="closeSheet('sGuests','bgGuests')" style="flex:1;padding:.7rem;border:none;border-radius:var(--radius-sm);background:var(--primary);color:#fff;font-family:var(--font);font-weight:800;cursor:pointer;font-size:.95rem">Done</button>
  </div>
</div>

<!-- Note Sheet -->
<div class="sheet-bg" id="bgNote" onclick="closeBg('bgNote','sNote')"></div>
<div class="sheet" id="sNote">
  <div class="sheet-pip"></div>
  <div class="sheet-hdr">
    <span class="sheet-title">Kitchen Note</span>
    <button class="sheet-x" onclick="closeSheet('sNote','bgNote')"><i class="fa fa-times"></i></button>
  </div>
  <div class="sheet-body">
    <textarea id="kitchenNote" rows="5" placeholder="e.g. No garlic for table 3, less spicy..."
              style="width:100%;padding:.875rem;border:1.5px solid var(--border);border-radius:var(--radius);font-size:.95rem;font-family:var(--font);resize:none;outline:none;line-height:1.55"></textarea>
  </div>
  <div class="sheet-foot">
    <button onclick="closeSheet('sNote','bgNote')" style="flex:1;padding:.7rem;border:none;border-radius:var(--radius-sm);background:var(--primary);color:#fff;font-family:var(--font);font-weight:800;cursor:pointer;font-size:.95rem"><i class="fa fa-check"></i> Save Note</button>
  </div>
</div>

<?php if($order_type==='delivery'): ?>
<!-- Delivery Info Sheet -->
<div class="sheet-bg" id="bgDling" onclick="closeBg('bgDling','sDling')"></div>
<div class="sheet" id="sDling">
  <div class="sheet-pip"></div>
  <div class="sheet-hdr">
    <span class="sheet-title"><i class="fa fa-motorcycle" style="color:var(--primary)"></i> Delivery Details</span>
    <button class="sheet-x" onclick="closeSheet('sDling','bgDling')"><i class="fa fa-times"></i></button>
  </div>
  <div class="sheet-body">
    <textarea id="dlingAddress" rows="3" placeholder="Full delivery address — flat/street, landmark, pincode"
              style="width:100%;padding:.875rem;border:1.5px solid var(--border);border-radius:var(--radius);font-size:.95rem;font-family:var(--font);resize:none;outline:none;line-height:1.55"></textarea>
    <div style="display:flex;align-items:center;gap:.625rem;margin-top:.875rem">
      <span style="font-weight:700;font-size:.85rem;white-space:nowrap">Delivery charge</span>
      <input type="number" id="dlingCharge" min="0" step="0.01" value="0"
             style="width:120px;padding:.6rem;border:1.5px solid var(--border);border-radius:var(--radius);font-size:.95rem;font-weight:700;text-align:right;outline:none">
    </div>
  </div>
  <div class="sheet-foot">
    <button onclick="saveDling()" style="flex:1;padding:.7rem;border:none;border-radius:var(--radius-sm);background:var(--primary);color:#fff;font-family:var(--font);font-weight:800;cursor:pointer;font-size:.95rem"><i class="fa fa-check"></i> Save Delivery Details</button>
  </div>
</div>
<?php endif; ?>

<!-- Coupon Sheet -->
<div class="sheet-bg" id="bgCoupon" onclick="closeBg('bgCoupon','sCoupon')"></div>
<div class="sheet" id="sCoupon">
  <div class="sheet-pip"></div>
  <div class="sheet-hdr">
    <span class="sheet-title"><i class="fa fa-ticket" style="color:var(--primary)"></i> Apply Coupon</span>
    <button class="sheet-x" onclick="closeSheet('sCoupon','bgCoupon')"><i class="fa fa-times"></i></button>
  </div>
  <div class="sheet-body">
    <div style="display:flex;gap:.5rem;margin-bottom:.875rem">
      <input type="text" id="couponCode" placeholder="Enter coupon code" style="text-transform:uppercase;flex:1;padding:.75rem .875rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:.95rem;font-family:var(--font);outline:none;letter-spacing:.08em">
      <button onclick="applyCoupon()" style="padding:.75rem 1.1rem;background:var(--primary);color:#fff;border:none;border-radius:var(--radius-sm);font-weight:800;cursor:pointer;font-size:.875rem">Apply</button>
    </div>
    <div id="couponResult"></div>
  </div>
</div>

<!-- ═══ Loading & Success ═══ -->
<div class="pos-loader" id="posLoader">
  <div class="loader-ring"></div>
  <div class="loader-txt" id="loaderTxt">Processing...</div>
</div>

<div class="pos-success" id="posSuccess">
  <div class="success-card" id="successCard">
    <span class="success-anim" id="successIcon">✅</span>
    <div class="success-title" id="successTitle">Payment Done!</div>
    <div class="success-inv" id="successInv"></div>
    <div class="success-change" id="successChange" style="display:none"></div>
    <div id="dispatchBox" style="display:none"></div>
    <div class="success-btns" id="successBtns">
      <button class="success-btn-new" onclick="newOrder()"><i class="fa fa-plus"></i> New Order</button>
      <button class="success-btn-print" onclick="reprintBill()"><i class="fa fa-print"></i> Print Bill Again</button>
    </div>
    <div class="success-btns" id="dispatchBtns" style="display:none">
      <button class="success-btn-new" onclick="closeDispatch()"><i class="fa fa-check"></i> Done</button>
    </div>
  </div>
</div>

<!-- KOT alert -->
<div class="kot-alert" id="kotAlert"></div>

<!-- ═══ JS ENGINE ═══ -->
<script>
const SYM     = '<?= $sym ?>';
const TAXTYPE = '<?= $taxType ?>';
const SVCPCT  = <?= $svcPct ?>;
const OMODE   = '<?= $order_type ?>';
const TABLEID = '<?= $table_id ?? '' ?>';
const BASE    = '<?= base_url() ?>';
const CN      = '<?= csrf_token() ?>';
const CT      = '<?= csrf_hash() ?>';

let cart=[], disc={type:'',val:0,amt:0,coupon:''}, cust={id:null,name:'',phone:''}, guests=1, note='', payMethod='cash', lastOid=null;

// ── Clock ─────────────────────────────────────────────────
setInterval(()=>{ const e=document.getElementById('pbclock'); if(e)e.textContent=new Date().toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit'}); },1000);

// ── Sheet helpers ─────────────────────────────────────────
function openSheet(id){ document.getElementById('bg'+id.slice(1))?.classList.add('on'); document.getElementById(id).classList.add('on'); document.body.style.overflow='hidden'; }
function closeSheet(id,bgId){ document.getElementById(id)?.classList.remove('on'); if(bgId)document.getElementById(bgId)?.classList.remove('on'); document.body.style.overflow=''; }
function closeBg(bgId,shId){ closeSheet(shId,bgId); }

// ── Search & Filter ───────────────────────────────────────
const ms=document.getElementById('msearch');
const msc=document.getElementById('msearchClear');
ms.addEventListener('input',function(){
  const q=this.value.toLowerCase().trim();
  msc.classList.toggle('show',q.length>0);
  const cat=document.querySelector('.cat-pill.on')?.dataset.cat||'all';
  filterMenu(q,cat);
});
function clearSearch(){ ms.value=''; msc.classList.remove('show'); filterMenu('',document.querySelector('.cat-pill.on')?.dataset.cat||'all'); ms.focus(); }
function filterMenu(q,cat){
  document.querySelectorAll('.mcard').forEach(c=>{
    const mq=!q||c.dataset.nm.includes(q);
    const mc=cat==='all'||c.dataset.cat===cat;
    c.style.display=mq&&mc?'':'none';
  });
}
document.querySelectorAll('.cat-pill').forEach(b=>b.addEventListener('click',function(){
  document.querySelectorAll('.cat-pill').forEach(x=>x.classList.remove('on'));
  this.classList.add('on');
  const q=ms.value.toLowerCase().trim();
  filterMenu(q,this.dataset.cat);
  this.scrollIntoView({behavior:'smooth',inline:'center',block:'nearest'});
}));

// ── Add to Cart ───────────────────────────────────────────
function handleItem(el){
  const vars=JSON.parse(el.dataset.vars||'[]');
  const adds=JSON.parse(el.dataset.adds||'[]');
  const item={ id:el.dataset.id, name:ucfirst(el.dataset.nm), price:parseFloat(el.dataset.price), tax:parseFloat(el.dataset.tax), type:el.dataset.type, vars, adds };
  el.classList.add('pop'); setTimeout(()=>el.classList.remove('pop'),220);
  if(vars.length||adds.length){ pendingItem=item; openVariantSheet(item); }
  else addToCart({...item,vid:null,vname:null,addons:[],qty:1,note:''});
}

let pendingItem=null;
function addToCart(item){
  const key=`${item.id}_${item.vid||''}_${item.addons.map(a=>a.id).sort().join(',')}`;
  const ex=cart.find(c=>c._k===key);
  if(ex){ ex.qty++; } else { cart.push({...item,_k:key}); }
  renderAll();
  toast(item.name+' added','success');
}

// ── Variant Sheet ─────────────────────────────────────────
function openVariantSheet(item){
  document.getElementById('sVariantTitle').textContent=item.name;
  let h='';
  if(item.vars.length){
    h+=`<div style="margin-bottom:1rem"><div style="font-size:.72rem;font-weight:800;color:var(--text-m);text-transform:uppercase;letter-spacing:.06em;margin-bottom:.5rem">Choose Variant <span style="color:var(--danger)">*</span></div><div class="variant-grid" id="varGrid">`;
    item.vars.forEach(v=>{ h+=`<div class="var-opt" data-vid="${v.id}" data-vprice="${v.price}" data-vname="${v.name}" onclick="selectVar(this)"><div class="var-name">${v.name}</div><div class="var-price">${SYM}${parseFloat(v.price).toFixed(2)}</div></div>`; });
    h+='</div></div>';
  }
  item.adds.forEach(g=>{
    const itype=g.selection_type==='single'?'radio':'checkbox';
    h+=`<div style="margin-bottom:1rem"><div style="font-size:.72rem;font-weight:800;color:var(--text-m);text-transform:uppercase;letter-spacing:.06em;margin-bottom:.5rem">${g.name} ${g.is_required?'<span style="color:var(--danger)">*</span>':'<span style="font-weight:400;opacity:.7">(optional)</span>'}</div>`;
    g.addons.forEach(a=>{ h+=`<div class="addon-opt"><input type="${itype}" name="ag${g.id}" value="${a.id}" data-nm="${a.name}" data-pr="${a.price}"><span class="addon-opt-name">${a.name}</span>${a.price>0?`<span class="addon-opt-price">+${SYM}${parseFloat(a.price).toFixed(2)}</span>`:''}</div>`; });
    h+='</div>';
  });
  h+=`<div style="margin-bottom:.25rem"><div style="font-size:.72rem;font-weight:800;color:var(--text-m);margin-bottom:.4rem">Special Instructions</div><input type="text" id="itemNote" placeholder="e.g. No onion, less spicy..." class="field-input"></div>`;
  document.getElementById('sVariantBody').innerHTML=h;
  openSheet('sVariant');
}
function selectVar(el){ document.querySelectorAll('.var-opt').forEach(o=>o.classList.remove('on')); el.classList.add('on'); }
function confirmVariant(){
  if(!pendingItem)return;
  const item=pendingItem;
  let vid=null,vname=null,price=item.price;
  if(item.vars.length){
    const s=document.querySelector('.var-opt.on');
    if(!s){toast('Please select a variant','error');return;}
    vid=s.dataset.vid; vname=s.dataset.vname; price=parseFloat(s.dataset.vprice);
  }
  const addons=[];
  document.querySelectorAll('[name^="ag"]:checked').forEach(i=>addons.push({id:i.value,name:i.dataset.nm,price:parseFloat(i.dataset.pr||0)}));
  const n=document.getElementById('itemNote')?.value||'';
  addToCart({...item,vid,vname,price,addons,qty:1,note:n});
  closeSheet('sVariant','bgVariant');
  pendingItem=null;
}

// ── Render ────────────────────────────────────────────────
function renderAll(){ renderCart(); renderMobileCart(); updateFab(); }

function renderCart(){
  const tot=calcTotals();
  const cnt=cart.reduce((s,i)=>s+i.qty,0);
  ['cartBadge','cartBadgeMob'].forEach(id=>{ const e=document.getElementById(id); if(e)e.textContent=cnt; });
  const empty=document.getElementById('cartEmpty');
  const body=document.getElementById('cartBody');
  if(!body)return;
  if(cart.length===0){
    if(empty)empty.style.display=''; else body.innerHTML=`<div class="cart-empty"><div class="cart-empty-icon"><i class="fa fa-cart-shopping"></i></div><div class="cart-empty-hint">Tap any item<br>to add to order</div></div>`;
    document.getElementById('cartTotals').style.display='none';
    ['btnKot','btnPay','btnKotMob','btnPayMob'].forEach(id=>{ const e=document.getElementById(id); if(e)e.disabled=true; });
    return;
  }
  if(empty)empty.style.display='none';
  body.innerHTML=cartItemsHTML();
  document.getElementById('cartTotals').style.display='';
  updateTotalsDOM(tot,'tSub','tDisc','tDiscRow','tTax','tSvc','tSvcRow','tRnd','tRndRow','tTotal');
  ['btnKot','btnPay','btnKotMob','btnPayMob'].forEach(id=>{ const e=document.getElementById(id); if(e)e.disabled=false; });
  ['payAmtChip','payAmtMob'].forEach(id=>{ const e=document.getElementById(id); if(e)e.textContent=SYM+tot.total.toFixed(2); });
  document.getElementById('coTotal').textContent=SYM+tot.total.toFixed(2);
  const pa=document.getElementById('payAmt'); if(pa)pa.value=tot.total.toFixed(2);
}

function renderMobileCart(){
  const tot=calcTotals();
  const mb=document.getElementById('mCartBody'); if(!mb)return;
  if(cart.length===0){ mb.innerHTML=`<div class="cart-empty"><div class="cart-empty-icon"><i class="fa fa-cart-shopping"></i></div><div class="cart-empty-hint">Tap items to add</div></div>`; document.getElementById('mCartTotals').style.display='none'; return; }
  mb.innerHTML=cartItemsHTML(true);
  const mt=document.getElementById('mCartTotals'); mt.style.display='';
  mt.innerHTML=totalsHTML(tot);
}

function cartItemsHTML(mobile=false){
  return cart.map((item,i)=>{
    const addt=item.addons.reduce((s,a)=>s+a.price,0);
    const unit=item.price+addt;
    const line=unit*item.qty;
    const isVeg=['veg','vegan'].includes(item.type);
    const dotClr=isVeg?'var(--success)':'var(--danger)';
    return `<div class="citem">
      <div class="citem-left">
        <div class="citem-name">
          <span style="display:inline-block;width:10px;height:10px;border:1.5px solid ${dotClr};border-radius:2px;margin-right:4px;vertical-align:middle;position:relative">
            <span style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:4px;height:4px;border-radius:50%;background:${dotClr}"></span>
          </span>${item.name}</div>
        ${item.vname?`<div class="citem-sub">${item.vname}</div>`:''}
        ${item.addons.map(a=>`<div class="citem-sub">+ ${a.name}${a.price>0?' (+'+SYM+a.price.toFixed(2)+')':''}</div>`).join('')}
        ${item.note?`<div class="citem-note">⚡ ${item.note}</div>`:''}
      </div>
      <div class="citem-right">
        <div class="citem-price">${SYM}${line.toFixed(2)}</div>
        <div class="qrow">
          <button class="qbtn minus" onclick="chgQty(${i},-1)">−</button>
          <span class="qval">${item.qty}</span>
          <button class="qbtn" onclick="chgQty(${i},1)">+</button>
        </div>
      </div>
    </div>`;
  }).join('');
}

function totalsHTML(tot){
  return `<div class="trow"><span>Subtotal</span><span>${SYM}${tot.sub.toFixed(2)}</span></div>
    ${tot.disc>0?`<div class="trow disc"><span>Discount</span><span>-${SYM}${tot.disc.toFixed(2)}</span></div>`:''}
    <div class="trow"><span>GST</span><span>${SYM}${tot.tax.toFixed(2)}</span></div>
    ${tot.svc>0?`<div class="trow"><span>Service</span><span>${SYM}${tot.svc.toFixed(2)}</span></div>`:''}
    ${Math.abs(tot.rnd)>.001?`<div class="trow"><span>Round Off</span><span>${tot.rnd>0?'+':''}${SYM}${tot.rnd.toFixed(2)}</span></div>`:''}
    <div class="trow grand"><span>TOTAL</span><span>${SYM}${tot.total.toFixed(2)}</span></div>`;
}

function updateTotalsDOM(tot,sub,discid,discrow,tax,svc,svcrow,rnd,rndrow,total){
  const gs=(id)=>document.getElementById(id);
  if(gs(sub)) gs(sub).textContent=SYM+tot.sub.toFixed(2);
  if(gs(tax)) gs(tax).textContent=SYM+tot.tax.toFixed(2);
  if(gs(total)) gs(total).textContent=SYM+tot.total.toFixed(2);
  if(gs(discrow)) gs(discrow).style.display=tot.disc>0?'':'none';
  if(gs(discid))  gs(discid).textContent='-'+SYM+tot.disc.toFixed(2);
  if(gs(svcrow))  gs(svcrow).style.display=tot.svc>0?'':'none';
  if(gs(svc))     gs(svc).textContent=SYM+tot.svc.toFixed(2);
  // delivery charge row (delivery orders only)
  const dRow=gs('tDlcRow'), dEl=gs('tDlc');
  if(dRow && dEl){ dRow.style.display=tot.dlc>0?'':'none'; dEl.textContent=SYM+tot.dlc.toFixed(2); }
  if(gs(rndrow))  gs(rndrow).style.display=Math.abs(tot.rnd)>.001?'':'none';
  if(gs(rnd))     gs(rnd).textContent=(tot.rnd>0?'+':'')+SYM+tot.rnd.toFixed(2);
}

function updateFab(){
  const cnt=cart.reduce((s,i)=>s+i.qty,0);
  const fab=document.getElementById('cartFab');
  const fbb=document.getElementById('fabBadge');
  if(fab){ fab.style.display=cnt>0?'flex':'none'; }
  if(fbb) fbb.textContent=cnt;
}

function chgQty(i,d){ cart[i].qty=Math.max(0,cart[i].qty+d); if(cart[i].qty===0)cart.splice(i,1); renderAll(); }
function clearCart(){ if(!confirm('Clear all items?'))return; cart=[]; disc={type:'',val:0,amt:0,coupon:''}; renderAll(); }

// ── Totals ────────────────────────────────────────────────
function calcTotals(){
  let sub=0,tax=0;
  cart.forEach(item=>{
    const at=item.addons.reduce((s,a)=>s+a.price,0);
    const lt=(item.price+at)*item.qty;
    sub+=lt;
    tax+=TAXTYPE==='exclusive'?lt*(item.tax/100):lt-lt/(1+item.tax/100);
  });
  const d=disc.amt||0;
  const svc=SVCPCT>0?(sub-d)*SVCPCT/100:0;
  const dc=(OMODE==='delivery'?(dling.charge||0):0);
  const pre=sub-d+tax+svc+dc;
  const total=Math.round(pre);
  const rnd=total-pre;
  return {sub:parseFloat(sub.toFixed(2)),tax:parseFloat(tax.toFixed(2)),disc:d,svc:parseFloat(svc.toFixed(2)),dlc:dc,rnd:parseFloat(rnd.toFixed(2)),total};
}

// ── Delivery details (delivery orders only) ───────────────
let dling={address:'',charge:0};
function saveDling(){
  dling.address=document.getElementById('dlingAddress').value.trim();
  dling.charge=parseFloat(document.getElementById('dlingCharge').value)||0;
  document.getElementById('dlingChipTxt').textContent=(dling.charge>0?'Delivery ':'' )+(dling.address? dling.address.slice(0,18)+'…' : 'Delivery info');
  renderAll();
  closeSheet('sDling','bgDling');
}

// ── Discount ──────────────────────────────────────────────
function calcDiscount(){
  const t=document.getElementById('discType').value;
  const v=parseFloat(document.getElementById('discVal').value)||0;
  _applyDiscount(t,v);
}
function calcDiscountMob(){
  const t=document.getElementById('discTypeMob').value;
  const v=parseFloat(document.getElementById('discValMob').value)||0;
  _applyDiscount(t,v);
}
function _applyDiscount(t,v){
  const sub=cart.reduce((s,i)=>s+(i.price+i.addons.reduce((a,b)=>a+b.price,0))*i.qty,0);
  let amt=t==='percent'?Math.min(sub,sub*v/100):t==='flat'?Math.min(v,sub):0;
  disc={type:t,val:v,amt:parseFloat(amt.toFixed(2)),coupon:disc.coupon};
  renderAll();
}
function applyCoupon(mgrPin){
  const code=document.getElementById('couponCode').value.trim();
  if(!code)return;
  const sub=cart.reduce((s,i)=>s+(i.price+i.addons.reduce((a,b)=>a+b.price,0))*i.qty,0);
  const payload={coupon_code:code,subtotal:sub};
  if(mgrPin)payload.mgr_pin=mgrPin;
  postF(BASE+'pos/order/apply-coupon',payload).then(d=>{
    const el=document.getElementById('couponResult');
    if(d.success){
      disc={type:'coupon',val:d.discount,amt:d.discount,coupon:code};
      renderAll();
      el.innerHTML=`<div style="background:var(--success-l);border:1px solid #BBF7D0;padding:.75rem;border-radius:var(--radius);color:var(--success);font-weight:700"><i class="fa fa-check-circle"></i> Applied! Saving ${SYM}${d.discount.toFixed(2)}</div>`;
      setTimeout(()=>closeSheet('sCoupon','bgCoupon'),1600);
    } else if(d.needs_override){
      askManagerPin(pin=>{ if(pin!==null) applyCoupon(pin); });
    } else {
      el.innerHTML=`<div style="background:var(--danger-l);border:1px solid #FECACA;padding:.75rem;border-radius:var(--radius);color:var(--danger);font-weight:700"><i class="fa fa-circle-exclamation"></i> ${d.message||'Invalid coupon'}</div>`;
    }
  });
}

// ── Manager PIN approval sheet (no native dialogs) ────────
function askManagerPin(onDone){
  const bg=document.createElement('div');
  bg.style.cssText='position:fixed;inset:0;background:rgba(2,6,23,.6);z-index:9998;backdrop-filter:blur(2px)';
  const sh=document.createElement('div');
  sh.style.cssText='position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);z-index:9999;width:min(340px,92vw);background:#fff;border-radius:18px;padding:1.4rem;box-shadow:0 24px 60px rgba(2,6,23,.4);font-family:var(--font,system-ui)';
  sh.innerHTML=`
    <div style="text-align:center;margin-bottom:.9rem">
      <div style="width:52px;height:52px;margin:0 auto .6rem;border-radius:50%;background:#FEF3C7;display:flex;align-items:center;justify-content:center;font-size:1.4rem">🔐</div>
      <div style="font-weight:900;font-size:1rem;color:#0F172A">Manager Approval</div>
      <div style="font-size:.74rem;color:#64748B;margin-top:.25rem">Discounts need a manager's OK.<br>Ask a manager to enter their PIN.</div>
    </div>
    <input id="mgrPinInput" type="password" inputmode="numeric" maxlength="10" placeholder="Manager PIN" style="width:100%;padding:.8rem;border:1.5px solid #E2E8F0;border-radius:12px;font-size:1.2rem;font-weight:800;text-align:center;letter-spacing:.4em;outline:none;box-sizing:border-box">
    <div id="mgrPinErr" style="display:none;font-size:.74rem;font-weight:700;color:#B91C1C;text-align:center;margin-top:.4rem"></div>
    <div style="display:flex;gap:.5rem;margin-top:.9rem">
      <button id="mgrPinCancel" style="flex:1;padding:.75rem;border:1.5px solid #E2E8F0;border-radius:12px;background:#fff;font-weight:800;cursor:pointer;font-size:.85rem">Cancel</button>
      <button id="mgrPinGo" style="flex:1.6;padding:.75rem;border:none;border-radius:12px;background:var(--primary);color:#fff;font-weight:900;cursor:pointer;font-size:.85rem">Authorise</button>
    </div>`;
  document.body.appendChild(bg);document.body.appendChild(sh);
  const close=(result)=>{bg.remove();sh.remove();onDone(result);};
  document.getElementById('mgrPinInput').focus();
  document.getElementById('mgrPinCancel').onclick=()=>close(null);
  document.getElementById('mgrPinGo').onclick=()=>close(document.getElementById('mgrPinInput').value.trim());
  document.getElementById('mgrPinInput').addEventListener('keydown',e=>{if(e.key==='Enter')close(e.target.value.trim());});
  bg.onclick=()=>close(null);
}

// ── Customer ──────────────────────────────────────────────
function searchCust(){
  const ph=document.getElementById('custSearch').value.trim(); if(!ph)return;
  fetch(BASE+'admin/customers?phone='+encodeURIComponent(ph)+'&ajax=1')
    .then(r=>r.json()).then(d=>{
      const el=document.getElementById('custResult');
      if(d.found){
        el.innerHTML=`<div class="cust-result"><div class="cust-result-info"><div class="cust-result-name">${d.name}</div><div class="cust-result-phone">${d.phone}</div>${d.points>0?`<div class="cust-result-pts">⭐ ${d.points} loyalty pts</div>`:''}</div><button class="cust-pick-btn" onclick="pickCust('${d.id}','${d.name}','${d.phone}',${d.points||0})">Select</button></div>`;
        document.getElementById('custName').value=d.name;
        document.getElementById('custPhone').value=d.phone;
      } else {
        el.innerHTML=`<div style="color:var(--text-m);font-size:.85rem;padding:.5rem 0">No customer found — fill details below.</div>`;
        document.getElementById('custPhone').value=ph;
      }
    });
}
function pickCust(id,name,phone,points){ cust={id,name,phone,points:points||0}; updateCustChip(); closeSheet('sCustomer','bgCustomer'); toast('Customer: '+name,'success'); }
function setCust(){ const n=document.getElementById('custName').value.trim(); const p=document.getElementById('custPhone').value.trim(); cust={id:cust.id||null,name:n,phone:p,points:cust.points||0}; updateCustChip(); closeSheet('sCustomer','bgCustomer'); if(n)toast('Customer set','success'); }
function clearCust(){ cust={id:null,name:'',phone:'',points:0}; if(disc.type==='loyalty'){disc={type:'',val:0,amt:0,coupon:''};} updateCustChip(); renderAll?.(); }

// ── Loyalty points redemption ─────────────────────────────
function redeemPoints(){
  if(!(cust.id&&cust.id!=='')){ toast('Select a customer first','error'); openSheet('sCustomer','bgCustomer'); return; }
  const pts=prompt('Redeem how many points?',cust.points>0?String(Math.min(cust.points,1000)):'50');
  if(pts===null)return;
  const n=parseFloat(pts); if(!n||n<=0)return;
  if(n>cust.points){ toast('Customer only has '+cust.points+' points','error'); return; }
  const sub=cart.reduce((s,i)=>s+(i.price+i.addons.reduce((a,b)=>a+b.price,0))*i.qty,0);
  postF(BASE+'pos/order/loyalty-preview',{points:n,subtotal:sub,customer_id:cust.id||''}).then(d=>{
    if(d.success&&d.discount>0){
      disc={type:'loyalty',val:n,amt:d.discount,coupon:''};
      renderAll();
      toast('Redeemed '+n+' points — saving '+SYM+d.discount.toFixed(2),'success');
    } else {
      toast(d.message||'Cannot redeem those points','error');
    }
  }).catch(()=>toast('Network error','error'));
}
function updateCustChip(){ const c=document.getElementById('chipCustomer'); if(!c)return; if(cust.name){c.innerHTML=`<i class="fa fa-user"></i> ${cust.name}`;c.classList.add('on');}else{c.innerHTML=`<i class="fa fa-user-plus"></i> Customer`;c.classList.remove('on');} }

// ── Guests ────────────────────────────────────────────────
function changeGuests(d){ guests=Math.max(1,Math.min(50,guests+d)); document.getElementById('guestNum').textContent=guests; const c=document.getElementById('guestsChipTxt'); if(c)c.textContent=guests+' Guest'+(guests>1?'s':''); }

// ── Checkout ──────────────────────────────────────────────
document.querySelectorAll('.pay-btn').forEach(b=>b.addEventListener('click',()=>selectPay(b)));
function selectPay(btn){
  document.querySelectorAll('.pay-btn').forEach(b=>b.classList.remove('on'));
  btn.classList.add('on'); payMethod=btn.dataset.method;
  document.getElementById('refBox').style.display=['card','upi','online'].includes(payMethod)?'':'none';
  document.getElementById('quickBtns').style.display=payMethod==='cash'?'':'none';
  const upiQr=payMethod==='upi';
  const qrEntry=document.getElementById('upiQrEntry');
  if(qrEntry) qrEntry.style.display=upiQr?'':'none';
  if(!upiQr){ stopUpiPoll(); const qb=document.getElementById('upiQrBox'); if(qb) qb.style.display='none'; }
  calcChange();
}

// ── UPI QR inside the checkout sheet ──────────────────────
let upiPollT=null, upiRef=null;
function stopUpiPoll(){ if(upiPollT){clearInterval(upiPollT);upiPollT=null;} }
function upiStatus(txt){ const el=document.getElementById('upiQrStatus'); if(el) el.textContent=txt; }
async function showUpiQr(){
  stopUpiPoll();
  try{
    showLoader('Preparing QR...');
    if(!lastOid){ const r=await createOrder(); if(!r.success)throw new Error(r.message||'Order failed'); lastOid=r.order_id; }
    const d=await postF(BASE+'pos/upi/qr',{order_id:lastOid});
    hideLoader();
    if(!d.success){ toast(d.message,'error'); return; }
    upiRef=d.attempt_ref;
    document.getElementById('upiQrImg').src=d.qr||'';
    document.getElementById('upiQrAmt').textContent=SYM+(d.amount||'0');
    document.getElementById('upiQrVpa').textContent=d.vpa||'';
    document.getElementById('upiQrExp').textContent=d.expires_at||'';
    document.getElementById('upiQrEntry').style.display='none';
    const box=document.getElementById('upiQrBox');
    box.style.display='flex';
    upiStatus('⏳ Waiting for customer payment…');
    pollUpi(d.status_url);
  }catch(e){ hideLoader(); toast(e.message,'error'); }
}
function pollUpi(url){
  upiPollT=setInterval(async()=>{
    try{
      const d=await (await fetch(url)).json();
      if(!d.success) return;
      if(d.state==='paid'){ stopUpiPoll(); upiStatus('✅ Payment received — order paid!'); setTimeout(()=>{ window.location=BASE+'pos/order/'+lastOid; },900); }
      else if(d.claimed){ upiStatus('📩 Customer confirmed payment — verify in your bank app, then tap Verify'); }
      else if(d.state==='expired'){ stopUpiPoll(); upiStatus('⏰ QR expired — tap New QR'); }
      else upiStatus('⏳ Waiting for customer payment…');
    }catch(e){}
  },3000);
}
async function verifyUpi(){
  const d=await postF(BASE+'pos/upi/verify',{attempt_ref:upiRef,txn_ref:document.getElementById('payRef')?.value||'',amount:''});
  if(!d.success){ toast(d.message,'error'); return; }
  stopUpiPoll();
  if(d.fully_paid){ toast('Payment verified','success'); setTimeout(()=>{ window.location=BASE+'pos/order/'+lastOid; },700); }
  else { upiStatus('₹'+d.paid+' collected — ₹'+d.balance+' outstanding'); toast(d.message,'info'); }
}
function setAmt(v){ const t=calcTotals().total; document.getElementById('payAmt').value=v==='exact'?t.toFixed(2):v; calcChange(); }
function calcChange(){
  const paid=parseFloat(document.getElementById('payAmt').value)||0;
  const total=calcTotals().total;
  const ch=paid-total;
  const cr=document.getElementById('changeRow'); const cv=document.getElementById('changeVal');
  if(ch>.009&&payMethod==='cash'){cr.style.display='';cv.textContent=SYM+ch.toFixed(2);}else{cr.style.display='none';}
}

// ── Split payment (advanced billing plan feature) ─────────
let splitMode=false;
const SPLIT_METHODS=['cash','card','upi','wallet','online','credit'];
function toggleSplit(){
  splitMode=!splitMode;
  document.getElementById('splitPanel').style.display=splitMode?'':'none';
  document.getElementById('btnSplitToggle').textContent=splitMode?'✕ Use single payment':'➕ Split Payment';
  if(splitMode){
    ['payGrid','amtBox','quickBtns','refBox','changeRow','upiQrEntry','upiQrBox'].forEach(i=>{const e=document.getElementById(i); if(e)e.style.display='none';});
    if(!document.querySelector('#splitList .split-row')) addSplitRow();
    recalcSplit();
  } else restoreSingle();
}
function restoreSingle(){
  document.getElementById('payGrid').style.display='';
  document.getElementById('amtBox').style.display='';
  document.getElementById('quickBtns').style.display=payMethod==='cash'?'':'none';
  document.getElementById('refBox').style.display=['card','upi','online'].includes(payMethod)?'':'none';
  document.getElementById('upiQrEntry').style.display=payMethod==='upi'?'':'none';
  document.getElementById('upiQrBox').style.display='none';
  calcChange();
}
function addSplitRow(){
  const div=document.createElement('div');
  div.className='split-row';
  div.style.cssText='display:flex;gap:.4rem;align-items:center';
  div.innerHTML='<select style="flex:1;padding:.55rem;border:1.5px solid var(--border);border-radius:10px;font-family:var(--font);font-size:.8rem;font-weight:700;background:#fff" onchange="recalcSplit()">'
    +SPLIT_METHODS.map(m=>'<option value="'+m+'">'+m.toUpperCase()+'</option>').join('')
    +'</select><input type="number" inputmode="decimal" placeholder="0.00" style="flex:1;min-width:0;padding:.55rem;border:1.5px solid var(--border);border-radius:10px;font-size:.85rem;font-weight:800" oninput="recalcSplit()">'
    +'<button onclick="this.parentElement.remove();recalcSplit()" style="padding:.55rem .6rem;border:1.5px solid var(--border);border-radius:10px;background:#fff;font-weight:900;cursor:pointer">✕</button>';
  document.getElementById('splitList').appendChild(div);
  recalcSplit();
}
function recalcSplit(){
  const tot=calcTotals().total;
  const sum=[...document.querySelectorAll('#splitList .split-row')].reduce((a,r)=>a+(parseFloat(r.querySelector('input').value)||0),0);
  const rem=tot-sum;
  const el=document.getElementById('splitRemain');
  if(!el) return;
  if(Math.abs(rem)<.01){ el.textContent='✅ Fully covered'; el.style.color='#15803D'; }
  else { el.textContent=SYM+Math.abs(rem).toFixed(2)+(rem>0?' remaining of ':' extra over ')+SYM+tot.toFixed(2); el.style.color=rem<-.01?'#B91C1C':'var(--text-m)'; }
}
function resetSplit(){
  splitMode=false;
  const p=document.getElementById('splitPanel'); if(p) p.style.display='none';
  const l=document.getElementById('splitList'); if(l) l.innerHTML='';
  const t=document.getElementById('btnSplitToggle'); if(t) t.textContent='➕ Split Payment';
  if(document.getElementById('payGrid')) restoreSingle();
}

async function processPayment(){
  stopUpiPoll();
  const paid=parseFloat(document.getElementById('payAmt').value)||0;
  const tot=calcTotals().total;
  let payments;
  if(splitMode){
    payments=[...document.querySelectorAll('#splitList .split-row')]
      .map(r=>({method:r.querySelector('select').value,amount:parseFloat(r.querySelector('input').value)||0}))
      .filter(p=>p.amount>0);
    if(!payments.length){ toast('Add at least one payment','error'); return; }
    const sum=payments.reduce((a,p)=>a+p.amount,0);
    if(sum<tot-.01){ toast('Split payments are '+SYM+(tot-sum).toFixed(2)+' short of the total!','error'); return; }
  } else {
    if(paid<tot-.01){toast('Amount less than total!','error');return;}
    payments=[{method:payMethod,amount:paid,reference:document.getElementById('payRef')?.value||''}];
  }
  const btn=document.getElementById('btnConfirmPay');
  btn.disabled=true; btn.innerHTML='<div style="display:flex;align-items:center;justify-content:center;gap:.5rem"><div style="width:18px;height:18px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin 1s linear infinite"></div> Processing...</div>';
  try {
    showLoader('Creating order...');
    if(!lastOid){ const r=await createOrder(); if(!r.success)throw new Error(r.message||'Order failed'); lastOid=r.order_id; }
    showLoader('Processing payment...');
    const d=await postF(BASE+'pos/order/checkout',{order_id:lastOid,payments:JSON.stringify(payments)});
    hideLoader();
    if(d.success){
      closeSheet('sCheckout','bgCheckout');
      autoKot(lastOid);
      // Open KOT slip for kitchen
      if (d.kot_slip_url) {
        setTimeout(() => {
          const kotWin = window.open(d.kot_slip_url + '?autoprint=1', 'kot_slip', 'width=380,height=650,scrollbars=yes');
        }, 300);
      }
      // Open bill slip for customer
      if (d.bill_slip_url) {
        setTimeout(() => {
          window.open(d.bill_slip_url + '?autoprint=1', 'bill_slip', 'width=380,height=750,scrollbars=yes');
        }, 800);
      }
      showSuccess(d, splitMode ? tot : paid, tot);
      // Delivery: open the rider dispatch panel while everything is fresh
      if(OMODE==='delivery'&&lastOid){ openDispatch(lastOid, d.delivery, null); }
      cart=[]; disc={type:'',val:0,amt:0,coupon:''}; lastOid=null; resetSplit(); renderAll();
    } else throw new Error(d.message||'Payment failed');
  } catch(e){ hideLoader(); toast(e.message,'error'); }
  finally{ btn.disabled=false; btn.innerHTML='<i class="fa fa-check"></i> Pay Now'; }
}

async function autoKot(oid){
  try{ await postF(BASE+'pos/order/print-kot',{order_id:oid}); }catch(e){}
}

const ADD_TO_ORDER = <?= (int)($add_to_order_id ?? 0) ?>;

async function createOrder(){
  const items=cart.map(i=>({menu_item_id:i.id,variant_id:i.vid,variant_name:i.vname,quantity:i.qty,notes:i.note,addons:i.addons}));
  if (ADD_TO_ORDER) {
    // Add Round mode — append to existing order
    return postF(BASE+'pos/order/add-round',{order_id:ADD_TO_ORDER,items:JSON.stringify(items)});
  }
  post={order_type:OMODE,table_id:TABLEID,customer_id:cust.id||'',customer_name:cust.name||'',customer_phone:cust.phone||'',no_of_guests:guests,discount_type:disc.type||'flat',discount_value:disc.type==='loyalty'?(disc.val||0):(disc.amt||0),coupon_code:disc.coupon||'',kitchen_notes:note,items:JSON.stringify(items)};
  if(OMODE==='delivery'){ post.delivery_address=dling.address; post.delivery_charge=dling.charge; }
  return postF(BASE+'pos/order/create',post);
}

function showSuccess(data,paid,total){
  const change=paid-total;
  document.getElementById('successInv').textContent='Invoice: '+(data.invoice_number||'–');
  const sc=document.getElementById('successChange');
  if(change>.009&&payMethod==='cash'){sc.style.display='';sc.textContent='💵 Change: '+SYM+change.toFixed(2);}else{sc.style.display='none';}
  document.getElementById('posSuccess').classList.add('on');
}

// ── RIDER DISPATCH ENGINE (delivery orders) ──────────────
// Runs right after the order is saved or billed: shows who is riding,
// lets the till auto-dispatch or hand-pick a rider without leaving POS.
let DISP=null, RIDERS=null, RIDERS_MODE='';
const MODE_LABEL={auto:'Own + Fleet (smart pick)',self:'Own riders only',dinovix:'DinoviX fleet'};
function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}

function openDispatch(oid,pre,title){
  if(OMODE!=='delivery'||!oid)return;
  DISP={oid:oid,assigned:!!(pre&&pre.assigned),rider_name:(pre&&pre.rider_name)||'',km:(pre&&pre.km)??null,busy:false,err:''};
  document.getElementById('successTitle').textContent=title||'Payment Done!';
  document.getElementById('successIcon').textContent=title?'🛵':'✅';
  document.getElementById('successCard').classList.add('disp');
  document.getElementById('successInv').style.display=title?'none':'';
  document.getElementById('posSuccess').classList.add('on');
  document.getElementById('successBtns').style.display='none';
  document.getElementById('dispatchBtns').style.display='';
  renderDispatch();
  // the server is the source of truth — reconcile (adds the km, catches
  // races where the order was auto-assigned while we were rendering)
  fetch(BASE+'pos/delivery/state/'+oid,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()).then(s=>{
    if(!s.success||!DISP||DISP.oid!==oid)return;
    const nowAssigned=!['','unassigned'].includes(s.delivery_status);
    if(nowAssigned!==DISP.assigned||(s.km!==null&&DISP.km===null)){
      DISP.assigned=nowAssigned;DISP.rider_name=s.rider_name||'';DISP.km=s.km;DISP.err='';renderDispatch();
    }
  }).catch(()=>{});
}
function renderDispatch(){
  const box=document.getElementById('dispatchBox');
  if(!DISP){box.style.display='none';return;}
  box.style.display='block';
  let inner='';
  if(DISP.busy){
    inner=`<div class="disp-status" style="background:#EFF6FF;border:1.5px solid #BFDBFE;color:#1D4ED8"><i class="fa fa-spinner fa-spin"></i> Finding the best free rider…</div>`;
  }else if(DISP.assigned){
    inner=`<div class="disp-status" style="background:#F0FDF4;border:1.5px solid #BBF7D0;color:#15803D">🛵 <b style="font-size:.95rem">${DISP.rider_name}</b> is riding this order${DISP.km?' · ≈'+DISP.km+' km':''}<br><small style="color:#16A34A">📲 Notified on the rider app with sound</small></div>`;
  }else{
    inner=`<div class="disp-status" style="background:#FFFBEB;border:1.5px solid #FDE68A;color:#B45309">⚠️ <b>Waiting for a rider</b>${DISP.err?'<br><small>'+DISP.err+'</small>':''}</div>`
      +`<div style="display:flex;gap:.5rem;margin-bottom:.6rem">
          <button onclick="dispAuto()" style="flex:1;padding:.7rem;border:none;border-radius:var(--radius-sm);background:var(--primary);color:#fff;font-weight:900;font-family:var(--font);font-size:.88rem;cursor:pointer"><i class="fa fa-bolt"></i> Auto-assign</button>
          <button onclick="dispChoose(this)" style="flex:1;padding:.7rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);background:#fff;color:var(--text);font-weight:900;font-family:var(--font);font-size:.88rem;cursor:pointer"><i class="fa fa-users"></i> Choose rider</button>
        </div><div id="dispList"></div>`;
  }
  box.innerHTML=inner;
}
function dispAuto(){
  DISP.busy=true;DISP.err='';renderDispatch();
  postF(BASE+'pos/delivery/auto/'+DISP.oid).then(d=>{
    DISP.busy=false;
    if(d.success){DISP.assigned=true;DISP.rider_name=d.rider_name;DISP.km=d.km;RIDERS=null;}
    else DISP.err=d.message||'Could not auto-assign';
    renderDispatch();
  }).catch(()=>{DISP.busy=false;DISP.err='Network error — try again';renderDispatch();});
}
function dispChoose(btn){
  const list=document.getElementById('dispList');
  if(!list)return;
  if(list.style.display==='block'){list.style.display='none';return;}
  list.style.display='block';
  btn.innerHTML='<i class="fa fa-spinner fa-spin"></i> Loading…';
  const draw=()=>{
    btn.innerHTML='<i class="fa fa-users"></i> Choose rider';
    if(!RIDERS){list.innerHTML='<div style="padding:.6rem;color:var(--text-m);font-size:.8rem">No riders yet — add them in Admin → Delivery Riders.</div>';return;}
    list.innerHTML=`<div style="font-size:.66rem;color:var(--text-m);margin-bottom:.45rem">Dispatch mode: <b style="color:var(--text)">${MODE_LABEL[RIDERS_MODE]||RIDERS_MODE}</b> — auto-assign picks the nearest free rider.</div>`
      +RIDERS.map(r=>{
      const dist=r.km!==null?'· ≈'+r.km+' km':'';
      const duty=r.duty?'🟢':'⚪';
      const busyTag=r.busy?`<span style="color:#B45309">busy(${r.busy})</span>`:'<span style="color:#16A34A">free</span>';
      const tag=r.employer==='dinovix'?'🛵 Fleet':'🏪 Own';
      return `<div class="disp-rider">
        <div style="min-width:0;flex:1"><b style="font-size:.85rem">${esc(r.name)}</b>
          <div style="font-size:.68rem;color:var(--text-m)">${tag} ${duty} ${busyTag} ${dist}</div></div>
        <button onclick="dispAssign(${r.id},'${esc(r.name).replace(/'/g,'&#39;')}')" style="padding:.45rem .7rem;border:none;border-radius:9px;background:var(--primary);color:#fff;font-weight:900;font-size:.75rem;cursor:pointer">Assign</button>
      </div>`;
    }).join('');
  };
  if(RIDERS){draw();return;}
  fetch(BASE+'pos/delivery/riders',{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()).then(d=>{
    if(d.success){RIDERS=d.riders;RIDERS_MODE=d.mode;}
    draw();
  }).catch(()=>{btn.innerHTML='<i class="fa fa-users"></i> Choose rider';list.innerHTML='<div style="padding:.6rem;color:var(--danger);font-size:.8rem">Could not load riders.</div>';});
}
function dispAssign(id,name){
  DISP.busy=true;DISP.err='';renderDispatch();
  postF(BASE+'pos/delivery/assign',{order_id:DISP.oid,rider_id:id}).then(d=>{
    DISP.busy=false;
    if(d.success){DISP.assigned=true;DISP.rider_name=d.rider_name||name;DISP.km=d.km;RIDERS=null;}
    else DISP.err=d.message||'Could not assign';
    renderDispatch();
  }).catch(()=>{DISP.busy=false;DISP.err='Network error — try again';renderDispatch();});
}
function closeDispatch(){
  document.getElementById('posSuccess').classList.remove('on');
  DISP=null;
  document.getElementById('successTitle').textContent='Payment Done!';
  document.getElementById('successIcon').textContent='✅';
  document.getElementById('successCard').classList.remove('disp');
  document.getElementById('successInv').style.display='';
  document.getElementById('successBtns').style.display='';
  document.getElementById('dispatchBtns').style.display='none';
  document.getElementById('dispatchBox').style.display='none';
}
function newOrder(){
  closeDispatch(); cust={id:null,name:'',phone:''}; guests=1; note=''; updateCustChip();
}
async function reprintBill(){
  if(!lastOid) return;
  if (/DinoviXCrm/i.test(navigator.userAgent) && (typeof window.AndroidDinoVIX !== 'undefined')) {
    window.AndroidDinoVIX.print(''+lastOid,'bill'); return;
  }
  // Try thermal printer first
  try {
    const d = await postF(BASE+'pos/order/print-bill',{order_id:lastOid});
    if(d.success){ toast('Printing...','success'); return; }
  } catch(e){}
  // Fallback: open web slip
  window.open(BASE+'pos/slip/bill/'+lastOid+'?autoprint=1','bill_slip','width=380,height=750,scrollbars=yes');
}

// ── KOT ──────────────────────────────────────────────────
async function doKot(){
  if(cart.length===0)return;
  showLoader('Sending to Kitchen...');
  try{
    if(!lastOid){const r=await createOrder();if(!r.success)throw new Error(r.message);lastOid=r.order_id;
      // COD flow: the till may not bill now — dispatch a rider right away
      if(OMODE==='delivery'){ hideLoader(); openDispatch(lastOid, r.auto_assign?{assigned:true,rider_name:r.auto_assign}:null, 'Order saved — dispatch a rider'); autoKot(lastOid); return; }
    }
    if (/DinoviXCrm/i.test(navigator.userAgent) && (typeof window.AndroidDinoVIX !== 'undefined')) {
      window.AndroidDinoVIX.print(''+lastOid,'kot');
      hideLoader(); showKotAlert('✅ KOT sent to printer','success'); return;
    }
    const d=await postF(BASE+'pos/order/print-kot',{order_id:lastOid});
    hideLoader();
    showKotAlert(d.success?'✅ KOT sent to kitchen!':'⚠️ Saved (printer offline)',d.success?'success':'warning');
  } catch(e){hideLoader();showKotAlert('⚠️ '+e.message,'error');}
}
async function payLater(){
  if(cart.length===0){ toast('Cart is empty','error'); return; }
  closeSheet('sCheckout','bgCheckout');
  showLoader('Saving order (Pay Later)...');
  try{
    if(!lastOid){ const r=await createOrder(); if(!r.success) throw new Error(r.message||'Order failed'); lastOid=r.order_id; }
    try{ await postF(BASE+'pos/order/print-kot',{order_id:lastOid}); }catch(e){}
    hideLoader();
    toast('Order saved — payment pending. Track it in Running Orders.','success');
    setTimeout(()=>{ window.location.href = BASE+'pos/running-orders'; }, 950);
  }catch(e){ hideLoader(); toast(e.message||'Could not save order','error'); }
}
function showKotAlert(msg,type){
  const clrs={success:'var(--success-l)',warning:'var(--warning-l)',error:'var(--danger-l)'};
  const bclrs={success:'#BBF7D0',warning:'#FDE68A',error:'#FECACA'};
  const tclrs={success:'var(--success)',warning:'var(--warning)',error:'var(--danger)'};
  const el=document.getElementById('kotAlert');
  el.innerHTML=`<div class="kot-alert-inner" style="background:${clrs[type]};border:1px solid ${bclrs[type]};color:${tclrs[type]}">${msg}</div>`;
  el.style.display='block';
  setTimeout(()=>el.style.display='none',3500);
}

// ── Loader ────────────────────────────────────────────────
function showLoader(txt='Processing...'){ document.getElementById('loaderTxt').textContent=txt; document.getElementById('posLoader').classList.add('on'); }
function hideLoader(){ document.getElementById('posLoader').classList.remove('on'); }

// ── Toast ─────────────────────────────────────────────────
function toast(msg,type='info'){
  const ic={success:'fa-check-circle',error:'fa-circle-exclamation',warning:'fa-triangle-exclamation',info:'fa-circle-info'};
  const t=document.createElement('div');
  t.className='pos-toast '+type;
  t.innerHTML=`<i class="fa ${ic[type]||ic.info}"></i>${msg}`;
  document.body.appendChild(t);
  setTimeout(()=>{t.style.transition='opacity .3s,transform .3s';t.style.opacity='0';t.style.transform='translateX(-50%) translateY(-8px)';setTimeout(()=>t.remove(),300);},2600);
}

// ── Utils ─────────────────────────────────────────────────
function postF(url,data={}){
  const body=new URLSearchParams({[CN]:CT,...data});
  return fetch(url,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-TOKEN':CT},body}).then(r=>r.json());
}
function ucfirst(s){ return s.charAt(0).toUpperCase()+s.slice(1); }

// Init
renderAll();
</script>
<?php $this->endSection(); ?>
