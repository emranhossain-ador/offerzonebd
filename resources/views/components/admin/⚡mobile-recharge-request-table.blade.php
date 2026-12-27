<?php

use App\Models\MobileRecharge;
use App\Models\Notifications;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public function mobileRecharge()
    {
        return MobileRecharge::with('user')->latest()->paginate(30);
    }

    //Handle delete
    protected $listeners = ['refresh-table' => 'refresh'];

    public function refresh()
    {
        $this->mobileRecharge();
    }

    public function statusChange($id, $status)
    {
        if (!in_array($status, ['success', 'rejected'], true)) {
            return;
        }

        $result = DB::transaction(function () use ($id, $status): ?array {
            $recharge = MobileRecharge::query()->lockForUpdate()->find($id);

            if (!$recharge || $recharge->status !== 'pending') {
                return null;
            }

            $updated = MobileRecharge::query()
                ->whereKey($recharge->id)
                ->where('status', 'pending')
                ->update(['status' => $status]);

            if ($updated !== 1) {
                return null;
            }

            $user = User::query()->lockForUpdate()->findOrFail($recharge->user_id);
            $balanceAfter = number_format((float) $user->balance, 2);
            if ($status === 'rejected') {
                $user->increment('balance', $recharge->amount);
                $user->refresh();
                $balanceAfter = number_format((float) $user->balance, 2);
            }

            $amount = number_format((float) $recharge->amount, 2);
            $description = $status === 'success'
                ? '৳' . $amount . ' মোবাইল রিচার্জ সফলভাবে ' . $recharge->mobile_number . ' নম্বরে সম্পন্ন হয়েছে। Request #' . $recharge->id . '.'
                : '৳' . $amount . ' মোবাইল রিচার্জ রিকোয়েস্টটি বাতিল করা হয়েছে এবং আপনার ওয়ালেটে ফেরত দেওয়া হয়েছে। বর্তমান ব্যালেন্স ৳' . $balanceAfter . '। ' . $recharge->mobile_number . ' নম্বরটি যাচাই করে পুনরায় চেষ্টা করুন। Request #' . $recharge->id . '.';

            Notifications::create([
                'title' => $status === 'success' ? 'মোবাইল রিচার্জ সফল হয়েছে' : 'মোবাইল রিচার্জ রিকোয়েস্টটি বাতিল হয়েছে',
                'user_id' => $user->id,
                'service_id' => $recharge->id,
                'type' => 'recharge',
                'description' => $description,
                'is_seen' => false,
            ]);

            return [
                'user_id' => (string) $user->id,
                'username' => $user->username,
                'request_id' => $recharge->id,
                'amount' => $amount,
                'mobile_number' => $recharge->mobile_number,
                'status' => $status,
                'description' => $description,
            ];
        });

        if ($result === null) {
            return;
        }

        try {
            app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                ['en' => $result['status'] === 'success' ? 'Mobile Recharge Successful' : 'Mobile Recharge Request Rejected'],
                ['en' => $result['description']],
                route('transactions', ['username' => $result['username']]),
                [$result['user_id']],
            );
        } catch (\Throwable $exception) {
            Log::warning('Mobile recharge status push notification failed after commit.', [
                'request_id' => $result['request_id'],
                'exception' => $exception::class,
            ]);
        }

        $this->dispatch('refresh-table');
        session()->flash('success', 'Recharge status updated successfully.');
    }
};
?>

<div>
    @if ($this->mobileRecharge()->isEmpty())
        <div class="text-center py-10">
            <i class="ri-search-line text-4xl text-muted-foreground"></i>
            <p class="mt-2 text-muted-foreground">No Mobile Recharge Request found</p>
        </div>
    @else
        <div
            class="overflow-x-auto w-full border border-border rounded-md scrollbar-thin scrollbar-thumb-primary scrollbar-track-transparent">
            <table class="w-full table-auto">
                <!-- Table Header -->
                <thead>
                    <tr class="bg-muted divide-x divide-border text-foreground text-sm font-semibold text-left">
                        <th class="px-3 py-4 pl-5 whitespace-nowrap">No.</th>
                        <th class="px-3 py-4 whitespace-nowrap">Name</th>
                        <th class="px-3 py-4 whitespace-nowrap">Operator</th>
                        <th class="px-3 py-4 whitespace-nowrap">Mobile Number</th>
                        <th class="px-3 py-4 whitespace-nowrap">Amount</th>
                        <th class="px-3 py-4 whitespace-nowrap">Create Date</th>
                        <th class="px-3 py-4 whitespace-nowrap">Status</th>
                        <th class="px-3 py-4 whitespace-nowrap text-center">Actions</th>
                    </tr>
                </thead>
                <!-- Table Body -->
                <tbody>

                    @foreach ($this->mobileRecharge() as $key => $recharge)
                        <!-- Example Row -->
                        <tr wire:key="{{ $recharge->id }}"
                            class="border-y divide-x divide-border border-border odd:bg-background text-foreground/80 font-normal tracking-wide text-sm">
                            <td class="px-3 py-4 pl-5 whitespace-nowrap">{{ $key + 1 }}</td>
                            <td class="px-3 py-4 whitespace-nowrap">{{ $recharge->user->name }}</td>
                            <td class="px-3 py-4 whitespace-nowrap capitalize">
                                {{ $recharge->operator }}
                            </td>
                            <td class="px-3 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="text-sm font-semibold bg-primary text-white px-2 py-1 rounded shadow-sm">{{ $recharge->mobile_number }}</span>
                                    <button type="button"
                                        class="w-8 h-8 border border-border/70 bg-muted text-foreground flex items-center justify-center cursor-pointer rounded-xs transition-all hover:border-primary hover:text-primary copyBtn"
                                        data-copy="{{ $recharge->mobile_number }}">
                                        <i class="ri-file-copy-line"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="px-3 py-4 whitespace-nowrap">
                                ৳ {{ $recharge->amount }}
                            </td>
                            <td class="px-3 py-4 whitespace-nowrap">
                                <span
                                    class="px-2 py-1 rounded shadow-[0_3px_5px] shadow-cyan-500/40 dark:bg-cyan-600 whitespace-nowrap bg-cyan-500 text-white text-xs font-semibold"><i
                                        class="ri-time-line font-normal!"></i>
                                    {{ $recharge->created_at->format('d M Y') . ' - ' . $recharge->created_at->format('h:i A') }}</span>
                            </td>
                            <td class="px-3 py-4 whitespace-nowrap">
                                {!! statusBadge($recharge->status) !!}
                            </td>
                            <td class="px-3 py-4 text-center whitespace-nowrap">
                                <div class="flex gap-2 justify-center">

                                    <el-dropdown class="inline-block">
                                        <button
                                            class="inline-flex w-full justify-center gap-x-1.5 rounded cursor-pointer border border-border bg-blue-400 text-white px-2.5 py-1.5 text-sm font-semibold ">

                                            {{ $recharge->status }}

                                            <svg viewBox="0 0 20 20" fill="currentColor" data-slot="icon"
                                                aria-hidden="true" class="-mr-1 size-5 text-white">
                                                <path
                                                    d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z"
                                                    clip-rule="evenodd" fill-rule="evenodd" />
                                            </svg>
                                        </button>

                                        @if ($recharge->status === 'pending')
                                            <el-menu anchor="bottom end" popover
                                                class="w-40 origin-top-right rounded-sm bg-background outline-1 -outline-offset-1 outline-border transition transition-discrete [--anchor-gap:--spacing(2)] data-closed:scale-95 data-closed:transform data-closed:opacity-0 data-enter:duration-100 data-enter:ease-out data-leave:duration-75 data-leave:ease-in">
                                                <div class="px-3 py-2 text-start divide-y divide-border/40">
                                                    <button type="button"
                                                        wire:click="statusChange({{ $recharge->id }}, 'success')"
                                                        class="w-full flex items-center gap-2 px-2 py-1.5 text-sm text-emerald-500 hover:bg-green-500/10 focus:outline-hidden cursor-pointer">
                                                        <span class="text-green-600"><i
                                                                class="fa-regular fa-circle-check"></i></span>
                                                        Success
                                                    </button>
                                                    <button type="button"
                                                        wire:click="statusChange({{ $recharge->id }}, 'rejected')"
                                                        class="w-full flex items-center gap-2 px-2 py-1.5 text-sm text-red-500 hover:bg-red-500/10 focus:outline-hidden cursor-pointer">
                                                        <span class="text-red-600"><i
                                                                class="fa-regular fa-circle-xmark"></i></span>
                                                        Reject
                                                    </button>
                                                </div>
                                            </el-menu>
                                        @endif
                                    </el-dropdown>

                                    <button onclick="confirmDelete({{ $recharge->id }}, 'mobile_recharges')"
                                        class="px-2.5 py-1.5 rounded bg-red-500 text-sm text-white shadow-[0_2px_5px] shadow-red-500/50 hover:shadow-none hover:bg-transparent hover:text-red-500 border border-red-500 font-normal transition-colors duration-200 cursor-pointer whitespace-nowrap">
                                        <i class="ri-delete-bin-line"></i>
                                        Delete
                                    </button>

                                </div>
                            </td>
                        </tr>
                    @endforeach

                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $this->mobileRecharge()->links() }}
        </div>

    @endif
</div>
