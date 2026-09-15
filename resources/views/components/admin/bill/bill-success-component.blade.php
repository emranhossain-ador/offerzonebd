<?php
use Livewire\Component;
use App\Models\BillPayment;
use App\Models\User;
use App\Models\Notifications;
use Livewire\Attributes\Validate;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public $id;
    public $user_id;

    #[Validate('required|image|mimes:jpeg,png,jpg,gif,svg,webp|max:5120')]
    public $photo = null;

    public function mount($data)
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->user_id = (int) ($data['user_id'] ?? 0);
        $this->photo = null;
    }

    public function removePhoto()
    {
        $this->photo = null;
    }

    // public function billSuccess()
    // {
    //     $this->validate([
    //         'photo' => 'required|image|mimes:jpeg,png,jpg,gif,svg,webp|max:5120',
    //     ]);

    //     $imgPath = $this->photo->store('images', 'public');

    //     BillPayment::where('id', $this->id)->update([
    //         'status' => 'success',
    //         'document_img' => $imgPath,
    //     ]);

    //     $billPayment = BillPayment::with('operator')->where('id', $this->id)->first();

    //     // Notification
    //     if ($billPayment) {
    //         Notifications::create([
    //             'title' => 'আপনার বিল পেমেন্ট সফল হয়েছে ✅',
    //             'user_id' => $this->user_id,
    //             'service_id' => $this->id,
    //             'type' => 'bill_payment',
    //             'description' => 'আপনার ' . ($billPayment->amount ?? '') . ' বিল পেমেন্ট সফল হয়েছে। অপারেটর: ' . ($billPayment->operator->title ?? 'N/A') . ' • বিল নম্বর: ' . ($billPayment->bill_number ?? '') . ' • মোবাইল নম্বর: ' . ($billPayment->mobile_number ?? '') . ' • মাস: ' . ($billPayment->month ?? 'N/A') . '। অনুগ্রহ করে তথ্যগুলো চেক করুন।',
    //             'is_seen' => false,
    //         ]);
    //     }

    //     $this->dispatch('popup-alert', [
    //         'title' => 'Bill Payment Successful',
    //         'icon' => 'success',
    //     ]);

    //     $this->dispatch('redirect-after', [
    //         'url' => route('admin.bill-payment-request'),
    //     ]);
    // }
};
?>

<div>
    
    <form action="{{ route('admin.billPayComplete', $id) }}" enctype="multipart/form-data" class="overflow-hidden rounded-xl border border-emerald-500/30 bg-card" method="POST">
        @csrf
        @method('put')

        <div class="flex items-center gap-3 border-b border-emerald-500/20 bg-emerald-500/10 px-4 py-4 sm:px-6">
            <span
                class="grid size-10 shrink-0 place-items-center rounded-full bg-emerald-500 text-white shadow-sm shadow-emerald-500/30">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-check size-5" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5"></path>
                </svg>
            </span>
            <div class="min-w-0">
                <h2 class="truncate text-base font-bold text-emerald-500">Successful Transaction</h2>
                <p class="text-xs text-foreground/80 sm:text-sm">Upload the payment confirmation document.</p>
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
                        <div class="grid size-12 place-items-center rounded-full bg-emerald-500/10 text-emerald-500">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-cloud-upload size-6">
                                <path d="M12 13v8"></path>
                                <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                                <path d="m8 17 4-4 4 4"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-semibold text-emerald-600 dark:text-emerald-400">Click to select
                            document</span>
                        <span class="text-xs text-muted-foreground">PNG, JPG, JPEG or WEBP (Max 5MB)</span>
                    </label>

                    {{-- Actual input is placed OUTSIDE label to prevent duplicate event triggers --}}
                    <input type="file" name="photo" id="document_img" accept="image/*" class="hidden">

                    @error('photo')
                        <p class="text-red-500 text-xs mt-2 flex items-center gap-1 font-medium">
                            <i class="ri-error-warning-line text-sm"></i> {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>

            <!-- Preview Column -->
            <div class="min-w-0">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-medium text-foreground">Document Preview</p>
                </div>

                <div
                    class="relative flex h-48 w-full flex-col items-center justify-center rounded-lg border-2 border-dashed border-emerald-500/30 bg-emerald-500/5 p-2 text-center overflow-hidden">

                    <img src="" alt="Document preview"  class="max-h-full max-w-full rounded object-contain shadow-xs">
                </div>
            </div>
        </div>

        <input type="text" name="userid" value="{{ $user_id }}" class="hidden">

        <div class="px-4 pb-4 sm:px-6 sm:pb-6">
            <button type="submit"
                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-500 px-6 py-3 text-sm font-semibold text-white transition-all hover:bg-emerald-600 disabled:opacity-50 tracking-wider cursor-pointer shadow-md shadow-emerald-500/20">
                <span class="inline-flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                        stroke-linejoin="round" class="lucide lucide-check size-4">
                        <path d="M20 6 9 17l-5-5"></path>
                    </svg>
                    Confirm Success
                </span>
            </button>
        </div>
    </form>
</div>
