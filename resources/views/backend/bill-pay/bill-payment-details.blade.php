@extends('backend.partials.admin-app')
@section('content')
    <!-- Title -->
    <div class="flex items-center justify-between">
        <!-- Left Title -->
        <h1 class="text-lg font-semibold text-foreground">Bill Details</h1>
        <!-- Link -->
        <nav>
            <ol class="flex items-center gap-1.5">
                <li>
                    <a class="inline-flex items-center gap-1.5 text-sm text-foreground/60 hover:text-foreground/80"
                        href="{{ route('admin.dashboard') }}">
                        Home
                        <svg class="stroke-current" width="17" height="16" viewBox="0 0 17 16" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path d="M6.0765 12.667L10.2432 8.50033L6.0765 4.33366" stroke="" stroke-width="1.2"
                                stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </a>
                </li>
                <li>
                    <a class="inline-flex items-center gap-1.5 text-sm text-foreground/60 hover:text-foreground/80"
                        href="{{ route('admin.bill-payment-request') }}">
                        Bill Payment Request
                        <svg class="stroke-current" width="17" height="16" viewBox="0 0 17 16" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path d="M6.0765 12.667L10.2432 8.50033L6.0765 4.33366" stroke="" stroke-width="1.2"
                                stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </a>
                </li>
                <li class="text-sm text-foreground">Bill Details</li>
            </ol>
        </nav>
    </div>

    <div class="card">
        <div class="card-header border-b border-border flex justify-between items-center">

            <div class="flex items-center gap-2.5">
                <span
                    class="w-10 h-10 shrink-0 flex items-center justify-center rounded-full bg-primary text-white text-xl"><i
                        class="ri-receipt-line"></i></span>
                <div>
                    <h5 class="text-lg font-bold text-foreground">Transaction Details</h5>
                    <p class="text-sm text-foreground/90">Review transaction information and update status</p>
                </div>
            </div>
            <span
                class="text-sm font-medium px-2.5 py-1.5 bg-blue-500/10 text-blue-500 rounded-lg capitalize whitespace-nowrap"><i
                    class="ri-time-line mr-1 font-normal!"></i> {{ $billPayment->status }}</span>
        </div>
        <div class="card-body grid gap-4 lg:grid-cols-2 lg:gap-5">

            <div class="overflow-hidden rounded-xl border border-border">
                <div class="flex items-center gap-3 border-b border-border/70 px-4 py-4 sm:px-6 bg-primary/10">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-primary text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" class="lucide lucide-zap size-5" aria-hidden="true">
                            <path
                                d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z">
                            </path>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="truncate text-base font-bold text-foreground sm:text-lg">Bill Payment Details</h2>
                        <p class="truncate text-xs text-muted-foreground sm:text-sm">Payment information</p>
                    </div>
                </div>
                <div>
                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5"><svg xmlns="http://www.w3.org/2000/svg"
                                width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="lucide lucide-user size-4 shrink-0 text-muted-foreground">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg><span class="truncate text-sm text-muted-foreground">Operator</span></div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left">
                            {{ $billPayment->operator->title }}</div>
                    </div>
                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5"><svg xmlns="http://www.w3.org/2000/svg"
                                width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="lucide lucide-file-text size-4 shrink-0 text-muted-foreground" aria-hidden="true">
                                <path
                                    d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z">
                                </path>
                                <path d="M14 2v5a1 1 0 0 0 1 1h5"></path>
                                <path d="M10 9H8"></path>
                                <path d="M16 13H8"></path>
                                <path d="M16 17H8"></path>
                            </svg><span class="truncate text-sm text-muted-foreground">Bill Number</span></div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left">
                            {{ $billPayment->bill_number }}</div>
                    </div>
                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5"><svg xmlns="http://www.w3.org/2000/svg"
                                width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="lucide lucide-coins size-4 shrink-0 text-muted-foreground" aria-hidden="true">
                                <path d="M13.744 17.736a6 6 0 1 1-7.48-7.48"></path>
                                <path d="M15 6h1v4"></path>
                                <path d="m6.134 14.768.866-.5 2 3.464"></path>
                                <circle cx="16" cy="8" r="6"></circle>
                            </svg><span class="truncate text-sm text-muted-foreground">Bill Amount</span></div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left">৳
                            {{ $billPayment->amount }}</div>
                    </div>
                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5"><svg xmlns="http://www.w3.org/2000/svg"
                                width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="lucide lucide-smartphone size-4 shrink-0 text-muted-foreground" aria-hidden="true">
                                <rect width="14" height="20" x="5" y="2" rx="2" ry="2"></rect>
                                <path d="M12 18h.01"></path>
                            </svg><span class="truncate text-sm text-muted-foreground">Mobile Number</span></div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left">
                            {{ $billPayment->mobile_number }}</div>
                    </div>
                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5"><svg xmlns="http://www.w3.org/2000/svg"
                                width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="lucide lucide-calendar-days size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true">
                                <path d="M8 2v4"></path>
                                <path d="M16 2v4"></path>
                                <rect width="18" height="18" x="3" y="4" rx="2"></rect>
                                <path d="M3 10h18"></path>
                                <path d="M8 14h.01"></path>
                                <path d="M12 14h.01"></path>
                                <path d="M16 14h.01"></path>
                                <path d="M8 18h.01"></path>
                                <path d="M12 18h.01"></path>
                                <path d="M16 18h.01"></path>
                            </svg><span class="truncate text-sm text-muted-foreground">Created At</span></div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left">
                            {{ $billPayment->created_at->format('d M, Y H:i A') }}</div>
                    </div>
                </div>
                <div class="p-4 sm:p-6">
                    <div class="flex gap-3 rounded-lg bg-primary/10 p-2 md:p-4 border border-primary/30">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" class="lucide lucide-info mt-0.5 size-5 shrink-0 text-primary"
                            aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M12 16v-4"></path>
                            <path d="M12 8h.01"></path>
                        </svg>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-primary">Note
                            </p>
                            <p class="text-sm text-muted-foreground">{{ $billPayment->note ?? 'No note available' }}</p>
                        </div>
                    </div>
                </div>

            </div>


            <section class="overflow-hidden rounded-xl border border-border">
                <div class="flex items-center gap-3 border-b border-border/70 px-4 py-4 sm:px-6 bg-emerald-500/10">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-emerald-500 text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" class="lucide lucide-user size-5" aria-hidden="true">
                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="truncate text-base font-bold text-foreground sm:text-lg">User Information</h2>
                        <p class="truncate text-xs text-muted-foreground sm:text-sm">Customer details</p>
                    </div>
                </div>

                <div>
                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-user size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span class="truncate text-sm text-muted-foreground">Name</span>
                        </div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left">
                            {{ $billPayment->user->name }}
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-mail size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true">
                                <path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"></path>
                                <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            </svg>
                            <span class="truncate text-sm text-muted-foreground">Email</span>
                        </div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left"
                            data-tsd-source="/src/routes/index.tsx:61:7">
                            <span class="block truncate">{{ $billPayment->user->email }}</span>
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round"
                                class="lucide lucide-at-sign size-4 shrink-0 text-muted-foreground" aria-hidden="true">
                                <circle cx="12" cy="12" r="4"></circle>
                                <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"></path>
                            </svg>
                            <span class="truncate text-sm text-muted-foreground">Username</span>
                        </div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left">
                            {{ $billPayment->user->username }}</div>
                    </div>

                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-border/70 px-4 py-3 last:border-0 sm:grid-cols-[minmax(0,180px)_minmax(0,1fr)] sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-wallet size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true">
                                <path
                                    d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1">
                                </path>
                                <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path>
                            </svg>
                            <span class="truncate text-sm text-muted-foreground">Balance</span>
                        </div>
                        <div class="min-w-0 text-right text-sm font-medium text-foreground sm:text-left">
                            <span class="font-bold text-emerald-500">৳ {{ $billPayment->user->balance }}</span>
                        </div>
                    </div>
                </div>
            </section>


        </div>
    </div>

    @if ($billPayment->document_img)
        <!-- Uploaded Payment Document Section -->
        <div class="card mt-6">
            <div class="card-header border-b border-border flex items-center justify-between">
                <h5 class="text-foreground font-semibold flex items-center gap-2">
                    <i class="ri-file-text-line text-emerald-500"></i> Payment Document / Receipt
                </h5>
                <a href="{{ Storage::url($billPayment->document_img) }}" target="_blank" download
                    class="px-3 py-1.5 bg-primary text-white rounded text-sm hover:bg-primary/80 transition-colors flex items-center gap-1.5">
                    <i class="ri-download-line"></i> Download Document
                </a>
            </div>
            <div class="card-body flex justify-center items-center bg-muted/20 p-6 rounded-b-xl">
                <a href="{{ Storage::url($billPayment->document_img) }}" target="_blank"
                    class="block group relative max-w-lg overflow-hidden rounded-lg border border-border shadow-sm">
                    <img src="{{ Storage::url($billPayment->document_img) }}" alt="Payment Confirmation Document"
                        class="w-full max-h-96 object-contain rounded-lg transition-transform duration-300 group-hover:scale-105">
                    <div
                        class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white font-medium gap-2">
                        <i class="ri-eye-line text-xl"></i> Click to View Full Image
                    </div>
                </a>
            </div>
        </div>
    @endif

    @if ($billPayment->status != 'success' && $billPayment->status != 'failed')
        <!-- Approve and Reject Form -->
        <div class="card">
            <div class="card-header border-b border-border">
                <h5 class="text-foreground">Success or Faild</h5>
            </div>

            @php
                $data = ['id' => $billPayment->id, 'user_id' => $billPayment->user_id];
                $id = $billPayment->id;
                $user_id = $billPayment->user_id;
            @endphp

            <div class="grid gap-4 lg:grid-cols-2 lg:gap-5 card-body">
                {{-- <livewire:admin.bill.bill-success-component :data="$data" /> --}}
                <div>
                    @if ($errors->any())
                        <div class="w-full px-4 py-3 bg-red-500/10 border border-red-400 text-red-500 rounded mb-4">
                            <ul class="text-sm">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('admin.billPayComplete', $id) }}" enctype="multipart/form-data"
                        class="overflow-hidden rounded-xl border border-emerald-500/30 bg-card" method="POST">
                        @csrf
                        @method('put')

                        <div
                            class="flex items-center gap-3 border-b border-emerald-500/20 bg-emerald-500/10 px-4 py-4 sm:px-6">
                            <span
                                class="grid size-10 shrink-0 place-items-center rounded-full bg-emerald-500 text-white shadow-sm shadow-emerald-500/30">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4"
                                    stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check size-5"
                                    aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5"></path>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-bold text-emerald-500">Successful Transaction</h2>
                                <p class="text-xs text-foreground/80 sm:text-sm">Upload the payment confirmation document.
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-4 p-4 sm:p-6 md:grid-cols-2">
                            <!-- Upload Input Column -->
                            <div class="min-w-0 flex flex-col justify-between">
                                <div>
                                    <span class="mb-2 block text-sm font-medium text-foreground">
                                        Success Document <span class="text-red-500">*</span>
                                    </span>

                                    {{-- Upload Trigger Box --}}
                                    <label for="document_img"
                                        class="flex w-full flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-emerald-500/40 bg-emerald-500/5 px-4 py-8 text-center transition-colors hover:bg-emerald-500/15 hover:border-emerald-500/70 cursor-pointer">
                                        <div
                                            class="grid size-12 place-items-center rounded-full bg-emerald-500/10 text-emerald-500">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                class="lucide lucide-cloud-upload size-6">
                                                <path d="M12 13v8"></path>
                                                <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                                                <path d="m8 17 4-4 4 4"></path>
                                            </svg>
                                        </div>
                                        <span class="text-sm font-semibold text-emerald-600 dark:text-emerald-400">Click to
                                            select
                                            document</span>
                                        <span class="text-xs text-muted-foreground">PNG, JPG, JPEG or WEBP (Max 5MB)</span>
                                        <input type="file" name="photo" id="document_img"
                                            accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden imageFile"
                                            required>
                                    </label>
                                </div>
                            </div>

                            <!-- Preview Column -->
                            <div class="min-w-0">
                                <div class="flex items-center justify-between mb-2">
                                    <p class="text-sm font-medium text-foreground">Document Preview</p>
                                </div>

                                <div
                                    class="relative flex h-48 w-full flex-col items-center justify-center rounded-lg border-2 border-dashed border-emerald-500/30 bg-emerald-500/5 p-2 text-center overflow-hidden">

                                    <img src="" alt="Document preview"
                                        class="max-h-full max-w-full rounded object-contain shadow-xs imgPreview">
                                </div>
                            </div>
                        </div>

                        <input type="text" name="userid" value="{{ $user_id }}" class="hidden">

                        <div class="px-4 pb-4 sm:px-6 sm:pb-6">
                            <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-500 px-6 py-3 text-sm font-semibold text-white transition-all hover:bg-emerald-600 disabled:opacity-50 tracking-wider cursor-pointer shadow-md shadow-emerald-500/20">
                                <span class="inline-flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                                        stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide lucide-check size-4">
                                        <path d="M20 6 9 17l-5-5"></path>
                                    </svg>
                                    Confirm Success
                                </span>
                            </button>
                        </div>
                    </form>
                </div>


                <!-- Fail form component -->
                <livewire:admin.bill.bill-failed-component :data="$data" />
            </div>

        </div>
    @endif
@endsection

@push('scripts')
    <script>
        $(document).on('change', '.imageFile', function(s) {
            if (this.files && this.files[0]) {
                let url = URL.createObjectURL(this.files[0]);
                $('.imgPreview').attr('src', url);
            }
        })
    </script>
@endpush()
