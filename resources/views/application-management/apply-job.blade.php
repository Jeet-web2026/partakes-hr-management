@php
$seoTitle = 'Job Application | ' . config('app.name');
$seoDescription = 'Submit your job application. Provide your personal details, availability and attach your bio data in PDF format.';

$input = 'w-full rounded-lg border border-white/10 bg-[#0b1220] px-3 py-3 text-sm text-white placeholder:text-slate-500 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500';
$inputError = 'w-full rounded-md border border-red-500/60 bg-[#0b1220] px-3 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500';
$fieldClass = fn (string $name) => $errors->has($name) ? $inputError : $input;

$label = 'mb-1.5 block text-sm font-medium text-slate-300';
$error = 'mt-1.5 text-xs text-red-400';
$hint = 'mt-1.5 text-xs text-slate-500';
$sectionTitle = 'text-sm font-semibold uppercase tracking-wider text-blue-400';
$card = 'rounded-lg border border-white/10 bg-[#111a2b]';
$chip = 'inline-block min-w-24 rounded-md border border-white/10 bg-[#0b1220] px-4 py-2 text-center text-sm text-slate-300 transition hover:border-white/20 peer-checked:border-blue-500 peer-checked:bg-blue-500/10 peer-checked:text-blue-300 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500';

$genders = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
$motherTongues = [
'bengali' => 'Bengali', 'english' => 'English', 'gujarati' => 'Gujarati',
'hindi' => 'Hindi', 'kannada' => 'Kannada', 'malayalam' => 'Malayalam',
'marathi' => 'Marathi', 'odia' => 'Odia', 'punjabi' => 'Punjabi',
'tamil' => 'Tamil', 'telugu' => 'Telugu', 'urdu' => 'Urdu', 'other' => 'Other',
];
$mobileTypes = ['Smart Phone' => 'Smart Phone', 'Featured Phone' => 'Feature Phone', 'Satellite Phone' => 'Satellite Phone'];
$mobileOs = ['Android' => 'Android', 'iOS' => 'iOS'];
$laptopOs = ['Android' => 'Android', 'iOS' => 'iOS', 'Windows' => 'Windows'];
$licenceTypes = ['Two Wheeler' => 'Two Wheeler', 'Four Wheeler' => 'Four Wheeler', 'Heavy Vehicle' => 'Heavy Vehicle'];
$relocationAreas = ['Within State' => 'Within State', 'Outside State' => 'Outside State', 'Outside Country' => 'Outside Country'];
$jobTypes = ['Full Time' => 'Full Time', 'Part Time' => 'Part Time', 'Both' => 'Both', 'Consultant' => 'Consultant'];
$yesNo = ['1' => 'Yes', '0' => 'No'];
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.css">
    <style>
        * {
            font-family: 'Figtree', sans-serif;
        }
    </style>
</head>

<body class="min-h-full bg-[#0b1220] font-sans text-slate-200 antialiased">
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">

        <div class="mb-6">
            <h1 class="text-xl font-semibold text-white">Job application</h1>
            <p class="mt-1 text-sm text-slate-400">
                Fields marked <span class="text-red-500" aria-hidden="true">*</span> are required.
            </p>
        </div>

        <x-globalresponse />

        <form method="POST"
            action="{{ route('application-management.store', ['token' => $token, 'orguin' => $orguin]) }}"
            enctype="multipart/form-data"
            class="space-y-6"
            id="application-form">
            @csrf

            {{-- Personal details --}}
            <section aria-labelledby="personal-heading" class="{{ $card }}">
                <div class="border-b border-white/10 px-6 py-4">
                    <h2 id="personal-heading" class="{{ $sectionTitle }}">Personal details</h2>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <div>
                        <label for="FaNm" class="{{ $label }}">First Name <span class="text-red-500">*</span></label>
                        <input id="FaNm" name="FaNm" type="text" maxlength="100" autocomplete="given-name" required
                            value="{{ old('FaNm') }}" class="{{ $fieldClass('FaNm') }}"
                            @error('FaNm') aria-invalid="true" aria-describedby="FaNm-error" @enderror>
                        @error('FaNm') <p id="FaNm-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="MiNm" class="{{ $label }}">Middle Name</label>
                        <input id="MiNm" name="MiNm" type="text" maxlength="100" autocomplete="additional-name"
                            value="{{ old('MiNm') }}" class="{{ $fieldClass('MiNm') }}">
                    </div>

                    <div>
                        <label for="SuNm" class="{{ $label }}">Surname <span class="text-red-500">*</span></label>
                        <input id="SuNm" name="SuNm" type="text" maxlength="100" autocomplete="family-name" required
                            value="{{ old('SuNm') }}" class="{{ $fieldClass('SuNm') }}"
                            @error('SuNm') aria-invalid="true" aria-describedby="SuNm-error" @enderror>
                        @error('SuNm') <p id="SuNm-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="Gend" class="{{ $label }}">Gender <span class="text-red-500">*</span></label>
                        <select id="Gend" name="Gend" required class="{{ $fieldClass('Gend') }}">
                            <option value="">Select gender</option>
                            @foreach ($genders as $value => $text)
                            <option value="{{ $value }}" @selected(old('Gend')===$value)>{{ $text }}</option>
                            @endforeach
                        </select>
                        @error('Gend') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="DOB" class="{{ $label }}">Date of Birth <span class="text-red-500">*</span></label>
                        <input id="DOB" name="DOB" type="date" required max="{{ now()->toDateString() }}"
                            value="{{ old('DOB') }}" class="{{ $fieldClass('DOB') }}">
                        @error('DOB') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="MoTu" class="{{ $label }}">Mother Tongue <span class="text-red-500">*</span></label>
                        <select id="MoTu" name="MoTu" required class="{{ $fieldClass('MoTu') }}">
                            <option value="">Select mother tongue</option>
                            @foreach ($motherTongues as $value => $text)
                            <option value="{{ $value }}" @selected(old('MoTu')===$value)>{{ $text }}</option>
                            @endforeach
                        </select>
                        @error('MoTu') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="Cutr_UIN" class="{{ $label }}">Country <span class="text-red-500">*</span></label>
                        <select id="Cutr_UIN" name="Cutr_UIN" required class="{{ $fieldClass('Cutr_UIN') }}">
                            <option value="">Select country</option>
                            @foreach ($countries as $country)
                            <option value="{{ $country->Admn_Cutr_Mast_UIN }}" @selected(old('Cutr_UIN')==$country->Admn_Cutr_Mast_UIN)>{{ $country->Name }}</option>
                            @endforeach
                        </select>
                        @error('Cutr_UIN') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="PinCod_UIN" class="{{ $label }}">Pincode of present location <span class="text-red-500">*</span></label>
                        <input id="PinCod_UIN" name="PinCod_UIN" type="text" maxlength="10" inputmode="numeric"
                            autocomplete="postal-code" placeholder="700024" required
                            value="{{ old('PinCod_UIN') }}" class="{{ $fieldClass('PinCod_UIN') }}"
                            aria-describedby="PinCod_UIN-hint">
                        <p id="PinCod_UIN-hint" class="{{ $hint }}">6 digits for India.</p>
                        @error('PinCod_UIN') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="Mo_No" class="{{ $label }}">Mobile number <span class="text-red-500">*</span></label>
                        <input id="Mo_No" name="Mo_No" type="tel" maxlength="15" autocomplete="tel" required
                            value="{{ old('Mo_No') }}" class="{{ $fieldClass('Mo_No') }}">
                        @error('Mo_No') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="Emai" class="{{ $label }}">Personal email address <span class="text-red-500">*</span></label>
                        <input id="Emai" name="Emai" type="email" maxlength="255" autocomplete="email" required
                            value="{{ old('Emai') }}" class="{{ $fieldClass('Emai') }}">
                        @error('Emai') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Devices, licence and relocation --}}
            <section aria-labelledby="devices-heading" class="{{ $card }}">
                <div class="border-b border-white/10 px-6 py-4">
                    <h2 id="devices-heading" class="{{ $sectionTitle }}">Devices, licence and relocation</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 p-6">

                    {{-- Own mobile --}}
                    <div class="space-y-5">
                        <legend class="{{ $label }}">Do you have your own mobile? <span class="text-red-500">*</span></legend>
                        <fieldset class="flex md:flex-row flex-col gap-3">
                            <div class="flex flex-wrap gap-3 w-1/4">
                                @foreach ($yesNo as $value => $text)
                                <label class="cursor-pointer">
                                    <input type="radio" name="Own_Mo" value="{{ $value }}" required
                                        @checked(old('Own_Mo')===$value) class="peer sr-only">
                                    <span class="{{ $chip }}">{{ $text }}</span>
                                </label>
                                @endforeach
                            </div>
                            @error('Own_Mo') <p class="{{ $error }}">{{ $message }}</p> @enderror

                            {{-- Type of mobile: unlocked when Own_Mo = Yes --}}
                            <div data-requires="Own_Mo" data-requires-value="1" class="w-2/4">
                                <select id="Mo_Type" name="Mo_Type" required class="{{ $fieldClass('Mo_Type') }}">
                                    <option value="">Select mobile type</option>
                                    @foreach ($mobileTypes as $value => $text)
                                    <option value="{{ $value }}" @selected(old('Mo_Type')===$value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                                @error('Mo_Type') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>

                            {{-- Operating system: unlocked when Mo_Type = Smart Phone --}}
                            <div data-requires="Mo_Type" data-requires-value="Smart Phone" class="w-2/4">
                                <select id="MO_OS" name="MO_OS" required class="{{ $fieldClass('MO_OS') }} w-full">
                                    <option value="">Select OS of the mobile</option>
                                    @foreach ($mobileOs as $value => $text)
                                    <option value="{{ $value }}" @selected(old('MO_OS')===$value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                                @error('MO_OS') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                        </fieldset>
                    </div>

                    {{-- Own laptop --}}
                    <fieldset class="space-y-5">
                        <legend class="{{ $label }}">Do you have your own laptop for personal use in running condition? <span class="text-red-500">*</span></legend>
                        <div class="flex flex-col gap-3 md:flex-row md:items-start">

                            <div class="flex flex-wrap gap-3">
                                @foreach ($yesNo as $value => $text)
                                <label class="cursor-pointer">
                                    <input type="radio" name="Own_Lptp" value="{{ $value }}" required
                                        @checked(old('Own_Lptp')===$value) class="peer sr-only">
                                    <span class="{{ $chip }}">{{ $text }}</span>
                                </label>
                                @endforeach
                            </div>
                            @error('Own_Lptp') <p class="{{ $error }}">{{ $message }}</p> @enderror

                            {{-- Laptop OS: unlocked when Own_Lptp = Yes --}}
                            <div data-requires="Own_Lptp" data-requires-value="1" class="md:w-3/4">
                                <select id="Lptp_OS" name="Lptp_OS" required class="{{ $fieldClass('Lptp_OS') }} w-full" aria-label="Laptop OS">
                                    <option value="">Select OS of the laptop</option>
                                    @foreach ($laptopOs as $value => $text)
                                    <option value="{{ $value }}" @selected(old('Lptp_OS')===$value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                                @error('Lptp_OS') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>

                        </div>
                    </fieldset>

                    {{-- Driving licence --}}
                    <fieldset class="space-y-5">
                        <legend class="{{ $label }}">Do you have a valid driving licence? <span class="text-red-500">*</span></legend>
                        <div class="flex flex-col md:flex-row md:items-start gap-3">

                            <div class="flex flex-wrap gap-3">
                                @foreach ($yesNo as $value => $text)
                                <label class="cursor-pointer">
                                    <input type="radio" name="Drvi_Lisc" value="{{ $value }}" required
                                        @checked(old('Drvi_Lisc')===$value) class="peer sr-only">
                                    <span class="{{ $chip }}">{{ $text }}</span>
                                </label>
                                @endforeach
                            </div>
                            @error('Drvi_Lisc') <p class="{{ $error }}">{{ $message }}</p> @enderror

                            {{-- Vehicle licence type: unlocked when Drvi_Lisc = Yes --}}
                            <div data-requires="Drvi_Lisc" data-requires-value="1" class="md:w-3/4">
                                <select id="Vcle_Type_Lisc" name="Vcle_Type_Lisc" required class="{{ $fieldClass('Vcle_Type_Lisc') }} w-full" aria-label="Vehicle type licence">
                                    <option value="">Select licence type</option>
                                    @foreach ($licenceTypes as $value => $text)
                                    <option value="{{ $value }}" @selected(old('Vcle_Type_Lisc')===$value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                                @error('Vcle_Type_Lisc') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>

                        </div>
                    </fieldset>

                    {{-- Relocation --}}
                    <fieldset class="space-y-5">
                        <legend class="{{ $label }}">Are you ready to relocate for your job? <span class="text-red-500">*</span></legend>
                        <div class="flex flex-col gap-3 md:flex-row md:items-start">

                            <div class="flex flex-wrap gap-3">
                                @foreach ($yesNo as $value => $text)
                                <label class="cursor-pointer">
                                    <input type="radio" name="Rlca" value="{{ $value }}" required
                                        @checked(old('Rlca')===$value) class="peer sr-only">
                                    <span class="{{ $chip }}">{{ $text }}</span>
                                </label>
                                @endforeach
                            </div>
                            @error('Rlca') <p class="{{ $error }}">{{ $message }}</p> @enderror

                            {{-- Relocation area: unlocked when Rlca = Yes --}}
                            <div data-requires="Rlca" data-requires-value="1" class="md:w-3/4">
                                <select id="Rlca_Area" name="Rlca_Area" required class="{{ $fieldClass('Rlca_Area') }} w-full" aria-label="Relocation area">
                                    <option value="">Select area</option>
                                    @foreach ($relocationAreas as $value => $text)
                                    <option value="{{ $value }}" @selected(old('Rlca_Area')===$value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                                @error('Rlca_Area') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>

                        </div>
                    </fieldset>

                </div>
            </section>

            {{-- Job preferences and documents --}}
            <section aria-labelledby="job-heading" class="{{ $card }}">
                <div class="border-b border-white/10 px-6 py-4">
                    <h2 id="job-heading" class="{{ $sectionTitle }}">Job preferences and documents</h2>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="Job_Intr" class="{{ $label }}">Interested in job <span class="text-red-500">*</span></label>
                        <select id="Job_Intr" name="Job_Intr" required class="{{ $fieldClass('Job_Intr') }}">
                            <option value="" disabled {{ old('Job_Intr') ? '' : 'selected' }}>Select a designation</option>
                            @foreach ($designations as $designation)
                            <option value="{{ $designation->Dsig_UIN }}"
                                {{ (string) old('Job_Intr') === (string) $designation->Dsig_UIN ? 'selected' : '' }}>
                                {{ $designation->Dsig_Name }}
                            </option>
                            @endforeach
                        </select>
                        @error('Job_Intr') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="Job_Type" class="{{ $label }}">Job type <span class="text-red-500">*</span></label>
                        <select id="Job_Type" name="Job_Type" required class="{{ $fieldClass('Job_Type') }}">
                            <option value="">Select job type</option>
                            @foreach ($jobTypes as $value => $text)
                            <option value="{{ $value }}" @selected(old('Job_Type')===$value)>{{ $text }}</option>
                            @endforeach
                        </select>
                        @error('Job_Type') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="Bio_Data_Path" class="{{ $label }}">Attached bio data <span class="text-red-500">*</span></label>
                        <input id="Bio_Data_Path" name="Bio_Data_Path" type="file" accept="application/pdf,.pdf" required
                            aria-describedby="Bio_Data_Path-hint"
                            class="block w-full cursor-pointer rounded-md border border-white/10 bg-[#0b1220] text-sm text-slate-300 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-600 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-white hover:file:bg-blue-700">
                        <p id="Bio_Data_Path-hint" class="{{ $hint }}">PDF only, up to 2 MB.</p>
                        @error('Bio_Data_Path') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Submit bar --}}
            <div class="flex flex-col gap-4 rounded-lg border border-white/10 bg-[#111a2b] p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-white">Ready to Submit ?</p>
                    <p class="mt-1 text-xs text-slate-400">Please review your details before submitting your application. Your personal information is stored securely and kept private.</p>
                </div>

                <button type="submit"
                    class="inline-flex shrink-0 items-center justify-center rounded-md bg-blue-600 px-6 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 focus-visible:ring-offset-[#111a2b] disabled:cursor-not-allowed disabled:opacity-60">
                    Submit Application
                </button>
            </div>
        </form>
    </main>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/4.0.0/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @if ($errors->has('Link_UIN'))
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            Swal.fire({
                icon: 'warning',
                title: 'Already Submitted',
                text: @json($errors->first('Link_UIN')),
                confirmButtonText: 'OK',
                allowOutsideClick: false,
                background: '#111a2b',
                color: '#f1f5f9',
                confirmButtonColor: '#2563eb',
            }).then(() => {
                // this link has been used, so stop a second attempt
                const btn = document.querySelector('#application-form button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Already submitted';
                }
            });
        });
    </script>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('application-form');
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            let confirmed = false;

            // --- Pincode validation based on country selection ---
            const countrySelect = document.getElementById('Cutr_UIN');
            const pincodeInput = document.getElementById('PinCod_UIN');

            function getSelectedCountryName() {
                if (!countrySelect) return '';
                const idx = countrySelect.selectedIndex;
                return idx >= 0 ? countrySelect.options[idx].text : '';
            }

            function showPincodeError(message) {
                // Remove any existing client-side error
                const existing = document.getElementById('PinCod_UIN-client-error');
                if (existing) existing.remove();
                if (!message || !pincodeInput) return;
                const errorEl = document.createElement('p');
                errorEl.id = 'PinCod_UIN-client-error';
                errorEl.className = 'mt-1.5 text-xs text-red-400';
                errorEl.textContent = message;
                pincodeInput.parentNode.appendChild(errorEl);
            }

            function clearPincodeError() {
                const existing = document.getElementById('PinCod_UIN-client-error');
                if (existing) existing.remove();
            }

            function validatePincode() {
                clearPincodeError();
                if (!pincodeInput || !countrySelect) return true;
                const pincode = pincodeInput.value.trim();
                if (!pincode) return true; // required rule handles empty
                const countryName = getSelectedCountryName();

                let isValid = true;
                let message = '';

                if (countryName === 'India') {
                    if (!/^\d{6}$/.test(pincode)) {
                        isValid = false;
                        message = 'The pincode must be 6 digits for India.';
                    }
                }

                if (!isValid) {
                    showPincodeError(message);
                    return false;
                }
                return true;
            }

            if (countrySelect) countrySelect.addEventListener('change', validatePincode);
            if (pincodeInput) pincodeInput.addEventListener('blur', validatePincode);

            // --- Remember selected attachment filename across validation errors ---
            const fileInput = document.getElementById('Bio_Data_Path');
            if (fileInput) {
                // Restore previously selected filename if page reloaded after validation error
                const storedName = sessionStorage.getItem('applied_bio_data_name');
                if (storedName) {
                    fileInput.dataset.selectedName = storedName;
                }
                fileInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        sessionStorage.setItem('applied_bio_data_name', this.files[0].name);
                    } else {
                        sessionStorage.removeItem('applied_bio_data_name');
                    }
                });
            }

            form.addEventListener('submit', (e) => {
                if (confirmed) return;

                // Validate pincode before showing the confirm popup
                if (!validatePincode()) {
                    e.preventDefault();
                    pincodeInput.focus();
                    return;
                }

                e.preventDefault();

                Swal.fire({
                    title: 'Submit Application?',
                    text: 'Please review your application details carefully before submitting. Once submitted, you will not be able to make any changes.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Submit',
                    cancelButtonText: 'Review Details',
                    reverseButtons: true,
                    focusCancel: true,
                    background: '#111a2b',
                    color: '#f1f5f9',
                    confirmButtonColor: '#2563eb',
                    cancelButtonColor: '#475569',
                }).then((result) => {
                    if (!result.isConfirmed) {
                        // "Review Details" or dialog dismissed: make sure the button is usable
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                        return;
                    }

                    confirmed = true;
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Submitting...';
                    form.submit();
                });
            });
        });
    </script>
    <script>
        (function() {
            var form = document.querySelector('form');
            var submitBtn = form.querySelector('button[type="submit"]');

            function currentValue(name) {
                var checked = form.querySelector('input[name="' + name + '"]:checked');
                if (checked) return checked.value;
                var select = form.querySelector('select[name="' + name + '"]');
                return select ? select.value : '';
            }

            function clearField(field) {
                if (field.type === 'radio') field.checked = false;
                else field.value = '';
            }

            function sync(fromUser) {
                // DOM order matters: a parent answer is cleared before its dependents are checked.
                form.querySelectorAll('[data-requires]').forEach(function(block) {
                    var unlocked = currentValue(block.dataset.requires) === block.dataset.requiresValue;
                    var wasUnlocked = !block.classList.contains('is-locked');

                    block.classList.toggle('is-locked', !unlocked);
                    block.classList.toggle('opacity-50', !unlocked);

                    block.querySelectorAll('input, select').forEach(function(field) {
                        field.disabled = !unlocked;
                        // Clear stale answers when the question above changes, so they aren't reused.
                        if (!unlocked && fromUser) clearField(field);
                    });

                    // Move the cursor to the newly unlocked field.
                    if (fromUser && unlocked && !wasUnlocked) {
                        var first = block.querySelector('select, input');
                        if (first) first.focus();
                    }
                });
            }

            form.addEventListener('change', function(e) {
                if (e.target.matches('input[type="radio"], select')) sync(true);
            });

            form.addEventListener('submit', function() {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Submitting…';
            });

            sync(false);

            var summary = document.getElementById('error-summary');
            if (summary) summary.focus();
        })();
    </script>
    <script src="{{ asset('assets/common.js') }}"></script>
</body>

</html>