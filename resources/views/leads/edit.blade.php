<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-content-primary">{{ __('Edit Lead:') }} {{ $lead->customer->name }}</h1>
            <p class="text-content-secondary mt-1">{{ __('Update lead / opportunity information') }}</p>
        </div>
        <x-back-button :href="route('leads.show', $lead)" />
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200">
            <p class="font-semibold">{{ __('Please fix the following:') }}</p>
            <ul class="mt-1 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('leads.update', $lead) }}" method="POST" enctype="multipart/form-data" novalidate
          data-loading-text="Saving…"
          class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
        @csrf
        @method('PUT')

        {{-- Info Umum --}}
        <section class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">
            <div>
<label for="pt_group" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                        {{ __('Lead from PT') }} <span class="text-red-500">*</span>
                        <x-info-tip tip="{{ __('The group company entity handling this lead: NTI, MGK, TPS, or WANI.') }}" />
                    </label>
                <x-glide-select name="pt_group" :label="__('Lead from PT')" required
                    :options="collect($ptGroups)->all()"
                    :value="old('pt_group', $lead->pt_group ?? '')"
                    :placeholder="__('Pilih PT')" :error="$errors->first('pt_group')" />
            </div>

            <div>
                <label for="incoming_date" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                    {{ __('Entry Date') }} <span class="text-red-500">*</span>
                    <x-info-tip tip="{{ __('The date this lead first reached the team (e.g. from chat/email).') }}" />
                </label>
                <x-datepicker name="incoming_date" id="incoming_date" required value="{{ old('incoming_date', $lead->incoming_date?->format('Y-m-d')) }}"></x-datepicker>
            </div>

            <div>
                <label for="source" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                    {{ __('Entered by') }}
                    <x-info-tip tip="{{ __('Where this lead came from: WhatsApp, email, phone, canvassing, event, etc.') }}" />
                </label>
                <x-glide-select name="source" :label="__('Entered by')"
                    :options="collect($sources)->map(fn ($s) => ['value' => $s, 'label' => \App\Http\Controllers\LeadController::label($s)])->all()"
                    :value="old('source', $lead->source ?? '')" :placeholder="__('Select')" />
            </div>

            <div>
                <label for="segment" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                    {{ __('Segmentation') }} <span class="text-red-500">*</span>
                    <x-info-tip tip="{{ __('Type of prospective client: End User, Vendor, System Integrator, Contractor, Gov, Principle, Distributor, or other.') }}" />
                </label>
                <x-glide-select name="segment" :label="__('Segmentation')" required
                    :options="collect($segments)->map(fn ($s) => ['value' => $s, 'label' => \App\Http\Controllers\LeadController::label($s)])->all()"
                    :value="old('segment', $lead->segment ?? '')"
                    :placeholder="__('Select Segmentation')" :error="$errors->first('segment')" />
            </div>

            <div>
                <label for="opportunity_type" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                    {{ __('Opportunity Type') }} <span class="text-red-500">*</span>
                    <x-info-tip tip="{{ __('RETAIL goes straight to the Inside Sales queue. PROJEK goes to Management Sales for assignment.') }}" />
                </label>
                <x-glide-select name="opportunity_type" :label="__('Opportunity Type')" required
                    :options="collect(\App\Models\Lead::OPPORTUNITY_TYPES)->map(fn ($type) => ['value' => $type, 'label' => \App\Models\Lead::opportunityTypeLabel($type)])->all()"
                    :value="old('opportunity_type', $lead->opportunity_type ?? 'project')"
                    :placeholder="__('Select Opportunity Type')" :error="$errors->first('opportunity_type')" />
            </div>

            @if(auth()->user()?->can('manage-marketing'))
                <div>
                    <label for="inside_sales_id" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                        {{ __('RETAIL Inside Sales PIC') }}
                        <x-info-tip tip="{{ __('Choose Aldy/Dini for RETAIL. Leave empty for a PROJEK so Management Sales can assign it.') }}" />
                    </label>
                    <x-glide-select name="inside_sales_id" :label="__('RETAIL Inside Sales PIC')"
                        :options="($insideSales ?? collect())->map(fn ($user) => ['value' => (string) $user->id, 'label' => $user->name])->all()"
                        :value="(string) old('inside_sales_id', $lead->assigned_to)"
                        :placeholder="__('General queue / Management Sales')" :error="$errors->first('inside_sales_id')" />
                </div>
            @endif
        </section>

        {{-- Data Customer --}}
        <section class="border-t border-slate-200">
            <label class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-3">
                {{ __('Customer Data') }} <span class="text-red-500">*</span>
                <x-info-tip tip="{{ __('Update the customer data related to this lead.') }}" />
            </label>

            <input type="hidden" name="customer_mode" value="existing">
            <input type="hidden" name="customer_id" value="{{ old('customer_id', $lead->customer_id) }}">

            <div class="space-y-4">
                <div>
                    <label for="customer_name" class="block text-sm font-medium text-content-secondary mb-1">
                        {{ __('Company') }} <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="customer_name" id="customer_name" value="{{ old('customer_name', $lead->customer->name) }}"
                           placeholder="{{ __('e.g. PT Koin Konstruksi') }}"
                           class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    @error('customer_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label for="customer_address" class="block text-sm font-medium text-content-secondary mb-1">{{ __('Address') }}</label>
                        <div class="flex items-start gap-2">
                            <textarea name="customer_address" id="customer_address" rows="2"
                                      placeholder="{{ __('e.g. Plaza Kebon Jeruk Block D7-8, Jl. Raya Perjuangan, West Jakarta 11530') }}"
                                      data-location-autocomplete
                                      class="w-full flex-1 rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('customer_address', $lead->customer->address) }}</textarea>
                            <x-maps-open-button input="customer_address" />
                            <x-location-autocomplete />
                        </div>
                        <p class="mt-1 text-xs text-content-tertiary">{{ __('Address opens in Google Maps.') }}</p>
                    </div>
                    <div>
                        <label for="customer_contact_person" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                            {{ __('PIC') }}
                            <x-info-tip tip="{{ __('Nama orang yang bisa dihubungi di perusahaan tersebut.') }}" />
                        </label>
                        <input type="text" name="customer_contact_person" id="customer_contact_person" value="{{ old('customer_contact_person', $lead->customer->picName()) }}"
                               placeholder="{{ __('e.g. Ms. Vita') }}"
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-sm font-medium text-content-secondary mb-1">{{ __('Office Phone') }}</label>
                        <input type="text" name="customer_phone" id="customer_phone" value="{{ old('customer_phone', $lead->customer->phone) }}"
                               placeholder="{{ __('e.g. 0812-3456-7890') }}"
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    </div>
                    <div>
                        <label for="customer_whatsapp" class="block text-sm font-medium text-content-secondary mb-1">{{ __('WhatsApp No.') }}</label>
                        <input type="text" name="customer_whatsapp" id="customer_whatsapp" value="{{ old('customer_whatsapp', $lead->customer->whatsapp) }}"
                               placeholder="{{ __('e.g. 0812-3456-7890') }}"
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    </div>
                    <div class="md:col-span-2">
                        <label for="customer_email" class="block text-sm font-medium text-content-secondary mb-1">{{ __('Email') }}</label>
                        <input type="email" name="customer_email" id="customer_email" value="{{ old('customer_email', $lead->customer->email) }}"
                               placeholder="{{ __('e.g. vita@ptkoin.com') }}"
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @error('customer_email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- Detail --}}
        <section class="border-t border-slate-200">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-2">
                <div class="md:col-span-2">
                    <label for="kebutuhan" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                        {{ __('Requirement') }} <span class="text-red-500">*</span>
                        <x-info-tip tip="{{ __('Summary of what the user needs: product, quantity, and whether installation is included.') }}" />
                    </label>
                    <textarea name="kebutuhan" id="kebutuhan" rows="4" required data-auto-grow
                              placeholder="{{ __('e.g. Cisco IP Phone 780 Series requirement with installation') }}"
                              class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('kebutuhan', $lead->kebutuhan) }}</textarea>
                    @error('kebutuhan') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="project_name" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                        {{ __('Project Name') }} <span class="text-xs font-normal text-content-tertiary">({{ __('Optional') }})</span>
                        <x-info-tip tip="{{ __('Name of the project this lead refers to, e.g. Warehouse CCTV Installation.') }}" />
                    </label>
                    <input type="text" name="project_name" id="project_name" maxlength="255"
                           value="{{ old('project_name', $lead->project_name) }}"
                           placeholder="{{ __('e.g. Warehouse CCTV Installation') }}"
                           class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    @error('project_name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="need_type" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                        {{ __('Need Type') }} <span class="text-red-500">*</span>
                        <x-info-tip tip="{{ __('What the customer needs: CCTV, IP Phone, Video Conference, Network, or others.') }}" />
                    </label>
                    <x-glide-select name="need_type" :label="__('Need Type')" required
                        :options="collect(\App\Models\Lead::NEED_TYPES)->map(fn ($t) => ['value' => $t, 'label' => \App\Models\Lead::needTypeLabel($t)])->all()"
                        :value="old('need_type', $lead->need_type ?? '')" :placeholder="__('Select Need Type')" :error="$errors->first('need_type')" />
                </div>

                <div>
                    <label for="procurement_status" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                        {{ __('Procurement Status') }}
                        <x-info-tip tip="{{ __('Whether this is a new installation or a replacement of existing units.') }}" />
                    </label>
                    <x-glide-select name="procurement_status" :label="__('Procurement Status')"
                        :options="collect(\App\Models\Lead::PROCUREMENT_STATUSES)->map(fn ($s) => ['value' => $s, 'label' => \App\Models\Lead::procurementStatusLabel($s)])->all()"
                        :value="old('procurement_status', $lead->procurement_status ?? '')" :placeholder="__('Select')" />
                </div>
            </div>
        </section>

        {{-- Penugasan --}}
        <section class="border-t border-slate-200">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                <div>
                    <label for="partner_id" class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                        {{ __('Related Partner') }}
                        <x-info-tip tip="{{ __('Select a partner if this lead involves a specific vendor/supplier/contractor. Optional.') }}" />
                    </label>
                    <x-glide-select name="partner_id" :label="__('Related Partner')" tags
                        :options="collect($partners)->map(fn ($p) => ['value' => $p->id, 'label' => $p->name, 'tag' => __(\App\Models\Partner::TYPES[$p->type] ?? $p->type)])->all()"
                        :value="old('partner_id', $lead->partner_id ?? '')" :placeholder="__('Select')" :empty-label="__('No Partner')" />
                </div>
            </div>
        </section>

        {{-- Lampiran --}}
        <section class="border-t border-slate-200 space-y-4">
            @if($lead->documents->isNotEmpty())
                <div>
                    <label class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-2">
                        {{ __('Current Attachments') }}
                        <x-info-tip tip="{{ __('Click the file name to view its contents.') }}" />
                    </label>
                    <ul class="space-y-1">
                        @foreach($lead->documents as $doc)
                            <li class="flex items-center justify-between gap-3">
                                <a href="{{ route('leads.attachments.show', [$lead, $doc]) }}" target="_blank"
                                   class="text-sm text-accent-600 hover:underline">{{ $doc->file_name }}</a>
                                <form action="{{ route('leads.attachments.destroy', [$lead, $doc]) }}" method="POST" class="inline-flex"
                                      data-confirm="{{ __('Delete this attachment?') }}" data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-button icon="delete" type="submit" title="{{ __('Delete') }}" />
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label class="flex items-center gap-1.5 text-sm font-medium text-content-secondary mb-1">
                    {{ __('Add Attachments (BOQ / User Requirements)') }}
                    <x-info-tip tip="{{ __('Upload the initial BOQ, specifications, or user requirement documents. Max 5 files per save, 10 MB per file.') }}" />
                </label>
                <input type="file" name="attachments[]" multiple
                       accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.txt,.csv"
                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-accent-50 file:text-accent-700 file:text-sm file:font-medium">
                @error('attachments')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('attachments.*')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </section>

        {{-- Aksi --}}
        <div class="flex justify-end gap-3 border-t border-slate-200">
            <x-secondary-button as="a" :href="route('leads.show', $lead)">{{ __('Cancel') }}</x-secondary-button>
            <x-primary-button>{{ __('Update Lead') }}</x-primary-button>
        </div>
    </form>
    @include('partials.auto-grow')
</x-app-layout>
