@extends('layouts.customer_portal')
@section('title','تکمیل پروفایل')
@section('content')
@php $meta=$member->customer->meta ?: []; @endphp
<div class="card hero"><h1 style="margin-top:0">تکمیل پروفایل و دریافت امتیاز 🎯</h1><p class="muted">برای فعال شدن پاداش تکمیل پروفایل، نام، موبایل، ایمیل معتبر و تاریخ تولد را وارد کنید.</p></div>
<div class="card">
<form method="post" action="{{ route('club.profile.update') }}">@csrf
<div class="grid grid-2">
<div><label>نام و نام خانوادگی</label><input name="full_name" value="{{ old('full_name',$member->customer->full_name) }}" required></div>
<div><label>شماره موبایل</label><input name="phone" value="{{ old('phone',$member->customer->phone) }}" class="ltr" required></div>
<div><label>ایمیل معتبر</label><input name="email" value="{{ old('email',$member->customer->email) }}" class="ltr" type="email" required></div>
<div><label>تاریخ تولد</label><input name="birthday" value="{{ old('birthday',$meta['birthday'] ?? '') }}" class="jdate" required placeholder="۱۳۷۰/۰۱/۰۱"></div>
<div><label>جنسیت</label><select name="gender"><option value="">انتخاب کنید</option><option value="female" @selected(old('gender',$meta['gender'] ?? '')==='female')>خانم</option><option value="male" @selected(old('gender',$meta['gender'] ?? '')==='male')>آقا</option></select></div>
<div><label>استان</label><select name="province" id="provinceSelect" data-current="{{ old('province',$meta['province'] ?? '') }}"><option value="">انتخاب استان</option></select></div>
<div><label>شهر</label><select name="city" id="citySelect" data-current="{{ old('city',$meta['city'] ?? '') }}"><option value="">ابتدا استان را انتخاب کنید</option></select></div>
<div style="grid-column:1/-1"><label>آدرس</label><input name="address" value="{{ old('address',$meta['address'] ?? '') }}" placeholder="خیابان، کوچه، پلاک..."></div>
<div><label>رمز عبور جدید، اختیاری</label><input type="password" name="password" placeholder="اگر نمی‌خواهید تغییر کند خالی بگذارید"></div>
<div><label>تکرار رمز عبور جدید</label><input type="password" name="password_confirmation"></div>
</div><button class="btn" style="margin-top:18px">ذخیره و دریافت پاداش</button></form></div>
<script src="{{ asset('js/iran-cities.js') }}"></script>
<script>
const ps=document.getElementById('provinceSelect'), cs=document.getElementById('citySelect');
function fillProvinces(){let cur=ps.dataset.current; Object.keys(window.IR_CITIES||{}).forEach(p=>{let o=new Option(p,p); if(p===cur)o.selected=true; ps.add(o)}); fillCities();}
function fillCities(){let p=ps.value, cur=cs.dataset.current; cs.innerHTML=''; if(!p){cs.add(new Option('ابتدا استان را انتخاب کنید',''));return;} cs.add(new Option('انتخاب شهر','')); (window.IR_CITIES[p]||[]).forEach(c=>{let o=new Option(c,c); if(c===cur)o.selected=true; cs.add(o)});}
ps.addEventListener('change',()=>{cs.dataset.current=''; fillCities();}); fillProvinces();
</script>
@endsection
