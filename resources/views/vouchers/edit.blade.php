<x-app-layout><div class="p-4"><h1>Edit Voucher</h1><form method="POST" action="{{ route('vouchers.update',$voucher) }}">@method('PUT')@include('vouchers._form')</form></div></x-app-layout>
