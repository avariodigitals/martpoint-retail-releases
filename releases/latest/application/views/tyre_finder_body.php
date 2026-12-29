<?php $finder_services = $finder_services ?? array(); ?>
<div class="tf" id="tyreFinder" data-search="<?= base_url('tyre_finder/search'); ?>" data-pos="<?= base_url(!empty($finder_mobile) ? 'mobile/sale' : 'pos'); ?>" data-mobile="<?= !empty($finder_mobile) ? 1 : 0; ?>" data-currency="<?= htmlspecialchars((string)$CURRENCY, ENT_QUOTES, 'UTF-8'); ?>" data-place="<?= htmlspecialchars((string)$CURRENCY_PLACE, ENT_QUOTES, 'UTF-8'); ?>" data-store="<?= htmlspecialchars((string)($store_name ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
  <form class="tf-search" id="tfForm" role="search">
    <label for="tfQuery">Size, vehicle or plate number</label>
    <div class="tf-row">
      <input type="search" id="tfQuery" autocomplete="off" placeholder="1956515, Corolla 2018 or KDJ-458HJ" value="<?= htmlspecialchars((string)$this->input->get('q', TRUE), ENT_QUOTES, 'UTF-8'); ?>">
      <button type="submit">Find tyres</button>
    </div>
  </form>
  <p class="tf-status" id="tfStatus" aria-live="polite">Type a size without the slashes, or the vehicle the customer drives.</p>
  <div class="tf-results" id="tfResults"></div>
  <section class="tf-quote" id="tfQuote" hidden>
    <h3>Price the job</h3>
    <div class="tf-qty" role="group" aria-label="Number of tyres">
      <?php foreach (array(1, 2, 3, 4, 6) as $n): ?><button type="button" data-qty="<?= $n; ?>" aria-pressed="<?= $n === 4 ? 'true' : 'false'; ?>"><?= $n; ?> tyre<?= $n > 1 ? 's' : ''; ?></button><?php endforeach; ?>
    </div>
    <div class="tf-qty tf-basis" role="group" aria-label="Price to quote">
      <button type="button" data-trade="0" aria-pressed="true">Retail price</button><button type="button" data-trade="1" aria-pressed="false">Wholesale price</button>
    </div>
    <?php if ($finder_services): ?>
    <div class="tf-services">
      <?php foreach ($finder_services as $service): ?>
      <label><input type="checkbox" class="tf-service" data-name="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?= (float)$service['price']; ?>"> <?= htmlspecialchars($service['name']); ?> <span><?= htmlspecialchars($CURRENCY.' '.store_number_format($service['price'])); ?></span></label>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="tf-totals" id="tfTotals"></div>
    <div class="tf-row">
      <input type="tel" id="tfPhone" aria-label="Customer WhatsApp number" placeholder="Customer WhatsApp, e.g. 08012345678">
      <button type="button" id="tfSend">Send options on WhatsApp</button>
    </div>
    <p class="tf-note">Prices are not held and stock is not reserved until you make the sale.</p>
  </section>
</div>
<link rel="stylesheet" href="<?= base_url('theme/css/tyre-finder.css?v=2'); ?>">
<script src="<?= base_url('theme/js/tyre-finder.js?v=4'); ?>"></script>
