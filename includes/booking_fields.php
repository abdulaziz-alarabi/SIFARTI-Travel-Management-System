<?php
/** Shared booking form fields (visitor + admin). */
function render_booking_fields(array $v, array $errors, array $hotels, array $camps): void
{ ?>
<div class="row g-3">
  <div class="col-md-4"><label class="form-label req" for="booking_type">نوع الحجز</label>
    <select class="form-select" id="booking_type" name="booking_type" required><?= options('booking_type', $v['booking_type'], true) ?></select><?= err($errors, 'booking_type') ?></div>
  <div class="col-md-4"><label class="form-label req" for="trip_type">نوع الرحلة</label>
    <select class="form-select" id="trip_type" name="trip_type" required><?= options('trip_type', $v['trip_type'], true) ?></select><?= err($errors, 'trip_type') ?></div>
  <div class="col-md-4"><label class="form-label req" for="num_people">عدد الأشخاص</label>
    <input class="form-control" type="number" min="1" max="500" id="num_people" name="num_people" required value="<?= e($v['num_people']) ?>"><?= err($errors, 'num_people') ?></div>
  <div class="col-md-3"><label class="form-label req" for="start_date">تاريخ البداية</label>
    <input class="form-control" type="date" id="start_date" name="start_date" data-start="#end_date" required value="<?= e($v['start_date']) ?>"><?= err($errors, 'start_date') ?></div>
  <div class="col-md-3"><label class="form-label req" for="end_date">تاريخ النهاية</label>
    <input class="form-control" type="date" id="end_date" name="end_date" required value="<?= e($v['end_date']) ?>"><?= err($errors, 'end_date') ?></div>
  <div class="col-md-3"><label class="form-label req" for="room_type">نوع الغرفة</label>
    <select class="form-select" id="room_type" name="room_type" required><?= options('room_type', $v['room_type'], true) ?></select><?= err($errors, 'room_type') ?></div>
  <div class="col-md-3"><label class="form-label req" for="transport_type">النقل</label>
    <select class="form-select" id="transport_type" name="transport_type" required><?= options('transport_type', $v['transport_type']) ?></select><?= err($errors, 'transport_type') ?></div>
  <div class="col-md-4"><label class="form-label" for="hotel_id">الفندق المفضّل</label>
    <select class="form-select" id="hotel_id" name="hotel_id"><?= options_from($hotels, $v['hotel_id'], true, 'بدون تفضيل') ?></select><?= err($errors, 'hotel_id') ?></div>
  <div class="col-md-4"><label class="form-label" for="campaign_code">الحملة</label>
    <select class="form-select" id="campaign_code" name="campaign_code"><?= options_from($camps, $v['campaign_code'], true, 'بدون حملة') ?></select><?= err($errors, 'campaign_code') ?></div>
  <div class="col-md-4"><label class="form-label req" for="phone">جوال التواصل</label>
    <input class="form-control" id="phone" name="phone" dir="ltr" required pattern="\+?[0-9]{9,15}" value="<?= e($v['phone']) ?>"><?= err($errors, 'phone') ?></div>
  <div class="col-12"><label class="form-label" for="extra_services">خدمات إضافية / ملاحظات</label>
    <textarea class="form-control" rows="3" id="extra_services" name="extra_services" maxlength="1000"><?= e($v['extra_services'] ?? '') ?></textarea><?= err($errors, 'extra_services') ?></div>
</div>
<?php }
