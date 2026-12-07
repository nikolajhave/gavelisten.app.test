---
sessionId: session-261024-173111-3vsl
---

# Requirements

### Overview & Goals
When a user enters an email address or mobile phone number on the login page (`/login`), the system currently routes unregistered identifiers directly into profile creation:
- **Email:** If no account exists for an email, the user is transitioned straight to `email_register` (asking for a password) without explicitly stating that no existing account was found.
- **Phone:** If no account exists for a phone number, an SMS OTP is dispatched immediately, and verifying the code silently creates a new user via `User::firstOrCreate(...)`.

This behavior creates friction and unintended consequences:
1. **Unintentional duplicate accounts:** Returning users who mistype their email or phone number are funneled into creating an empty profile instead of being notified that their intended account was not recognized.
2. **Resource waste:** Dispatching SMS verification codes to mistyped phone numbers wastes SMS credits and sends unexpected text messages to third parties while leaving the user stranded.
3. **Cognitive clarity:** Users should understand whether they are authenticating into an existing account or establishing a brand new profile.

The goal is to provide clear, prompt feedback whenever an account is not found—displaying informative copy like *"Der blev ikke fundet en profil med denne e-mail / dette telefonnummer. Vil du oprette en profil med denne xxx?"*—while preserving the smooth, frictionless onboarding flow that makes getting started effortless.

### Scope
- **In Scope:**
  - Phone number existence check before dispatching SMS verification codes.
  - Informational confirmation prompt for unregistered phone numbers before triggering SMS.
  - Informational notice and confirmation on the registration step when an unregistered email is submitted.
  - Clear "Change / Edit" controls to immediately correct typos.
  - Complete Danish (`lang/da.json`) and English (`lang/en.json`) localization.
  - Automated Pest feature test coverage for both existing and non-existing email and phone flows.
- **Out of Scope:**
  - Modifying third-party OAuth flows (Google Login already provides native account linking and confirmation).
  - Changing password hashing, session mechanics, or wishlist authorization.

### User Stories
- **As a returning user who made a typo in my email or phone number**, I want the application to alert me that no profile was found and allow me to correct my input, so that I don't accidentally create an empty duplicate account or wait for an SMS sent to the wrong number.
- **As a new visitor**, I want to be informed that no profile exists for my details and be asked if I wish to create a new profile, so that I have clear transparency and positive consent over creating an account.
- **As an existing user logging in**, I want my login experience to remain immediate and frictionless without extra verification hurdles.

### Functional Requirements
- **Phone Authentication Flow:**
  - When the user submits a phone number on the login screen:
    - The phone number is normalized to E.164 format via the existing `E164PhoneNumberCast` logic.
    - If a `User` record exists with that phone number:
      - The OTP code is dispatched immediately via SMS as before, and the user transitions to the `otp` entry screen.
    - If NO `User` record exists with that phone number:
      - No SMS is sent yet.
      - The user is presented with a confirmation view:
        - Notice: *"Der blev ikke fundet en profil med :phone."* / *"No account found with :phone."*
        - Question: *"Vil du oprette en profil med dette telefonnummer?"* / *"Would you like to create a profile with this phone number?"*
        - Primary action: *"Ja, send kode og opret profil"* / *"Yes, send code and create profile"*, which dispatches the SMS OTP and transitions to the `otp` step.
        - Secondary action: *"Ret telefonnummer"* / *"Edit phone number"*, which returns to the phone input field so the user can correct a mistyped number.
- **Email Authentication Flow:**
  - When the user submits an email address:
    - If a `User` record exists with a password:
      - Transitions to `email_password` (Log In) as before.
    - If NO `User` record exists:
      - Transitions to `email_register` (Create Account).
      - Displays an informative, distinct banner above the password field:
        - Notice: *"Der blev ikke fundet en profil med :email."* / *"No account found with :email."*
        - Question: *"Vil du oprette en profil med denne e-mailadresse? Vælg en adgangskode nedenfor for at oprette din profil."* / *"Would you like to create a profile with this email? Choose a password below to create your account."*
        - Clear *"Skift e-mail"* link right next to the email address to fix typos immediately before entering a password.
- **Localization:**
  - Danish strings added to `lang/da.json` adhering to existing application phrasing (`profil`, `adgangskode`, `telefonnummer`, `e-mail`).
  - English strings added to `lang/en.json`.

# Technical Design

### Current Implementation
- **Component:** `App\Livewire\Auth\PhoneAuth` (`app/Livewire/Auth/PhoneAuth.php`) manages the multi-step state machine:
  - Step `'phone'` holds the initial input form with tabs for phone and email.
  - Step `'otp'` prompts for the 6-digit code.
  - Step `'email_password'` prompts for the password.
  - Step `'email_register'` prompts for password creation.
  - Step `'name'` prompts for the user's name if not yet set.
- **View:** `resources/views/livewire/auth/phone-auth.blade.php` renders the form cards conditionally based on `$step`.
- **Phone Formatting:** Both `User` and `PhoneVerificationCode` cast phone numbers through `App\Casts\E164PhoneNumberCast`, standardizing Danish numbers (e.g. `12 34 56 78` or `12345678`) to `+4512345678`.

### Key Decisions
1. **Pre-SMS Confirmation for Phone vs. Post-SMS Notice:**
   - *Chosen Approach:* Check for user existence **before** dispatching the SMS OTP.
   - *Rationale:* An SMS message has tangible financial cost and external side-effects. If a returning user mistypes their number, sending an SMS immediately is harmful (spamming an unintended recipient and leaving the user waiting indefinitely). Verifying user presence first protects the user from silent typos, saves SMS costs, and eliminates confusion.
2. **Context-Aware Presentation for Email:**
   - *Chosen Approach:* For email, transition directly to the `email_register` step while rendering a prominent informational callout above the password input.
   - *Rationale:* Unlike phone authentication, creating an account via email is not finalized until the user inputs and submits a password. Adding an empty intermediate "Click yes to continue" screen before showing the password input would add an unnecessary click. Displaying the notification directly on `email_register` fulfills the goal of informing the user while maintaining high efficiency.
3. **E.164 Phone Normalization Helper:**
   - *Chosen Approach:* Use `(new User(['phone' => $this->phone]))->phone` or instantiate `E164PhoneNumberCast` to query the database accurately.
   - *Rationale:* Ensures that format differences (spaces, leading +45) query the exact same user record as in `VerifyPhoneVerificationCode`.

### Proposed Changes

#### 1. `app/Livewire/Auth/PhoneAuth.php`
- Add step `'confirm_phone_register'` to handle the phone confirmation state.
- In `sendOtp(SendPhoneVerificationCode $sender)`:
  - Validate the phone number.
  - Normalize the phone number using `E164PhoneNumberCast`.
  - Check `User::query()->where('phone', $normalizedPhone)->exists()`.
  - If the user exists: dispatch OTP via `$sender->execute($this->phone)`, set `$this->step = 'otp'`, and set status message.
  - If the user does not exist: do not dispatch SMS; set `$this->step = 'confirm_phone_register'`.
- Add `confirmRegisterWithPhone(SendPhoneVerificationCode $sender)`:
  - Dispatches the OTP code via `$sender->execute($this->phone)`.
  - Sets `$this->step = 'otp'` and status message.
- In `continueWithEmail()`:
  - Set a boolean flag `$isNewEmail = true` when `$user === null` so the view can render the informative callout banner.

#### 2. `resources/views/livewire/auth/phone-auth.blade.php`
- In the header title and description:
  - When `$step === 'confirm_phone_register'`: Title = `"Opret profil"` / `"Create Account"`, Subtitle = `"Der blev ikke fundet en profil med dette telefonnummer."`
- Add step template for `confirm_phone_register`:
  - Informational alert container with phone icon and clear prompt:
    `"Vil du oprette en profil med :phone?"`
  - Explanatory note: `"Vi sender en 6-cifret bekræftelseskode på SMS for at bekræfte dit nummer."`
  - Primary button: `"Ja, send kode og opret profil"` (`wire:click="confirmRegisterWithPhone"`).
  - Secondary button / link: `"Ret telefonnummer"` (`wire:click="editPhone"`).
- In step `email_register`:
  - Insert an informative banner above the password field:
    `"Der blev ikke fundet en profil med :email. Vil du oprette en profil med denne e-mailadresse?"`

#### 3. `lang/da.json` & `lang/en.json`
- Add translation pairs:
  - `"No account found with this phone number."` => `"Der blev ikke fundet en profil med dette telefonnummer."`
  - `"Would you like to create a profile with :phone?"` => `"Vil du oprette en profil med :phone?"`
  - `"No account found with this email."` => `"Der blev ikke fundet en profil med denne e-mail."`
  - `"Would you like to create a profile with :email?"` => `"Vil du oprette en profil med :email?"`
  - `"Yes, send code and create profile"` => `"Ja, send kode og opret profil"`
  - `"Edit phone number"` => `"Ret telefonnummer"`

### Architecture Diagram

```mermaid
graph TD
    Start[User arrives at /login] --> ModeChoice{Auth Mode?}
    
    ModeChoice -->|Phone| PhoneInput[Enters Phone Number]
    PhoneInput --> CheckPhone{User exists in DB?}
    CheckPhone -->|Yes: Existing User| SendSMSLogin[Send OTP SMS immediately]
    SendSMSLogin --> OtpStep[Step: otp - Verify Code]
    OtpStep --> AuthSuccess[Logged In & Redirected]
    
    CheckPhone -->|No: Unregistered Phone| ConfirmPhoneStep[Step: confirm_phone_register<br/>'Ingen profil fundet. Vil du oprette en profil?']
    ConfirmPhoneStep -->|Ret telefonnummer| PhoneInput
    ConfirmPhoneStep -->|Ja, opret profil| SendSMSRegister[Send OTP SMS]
    SendSMSRegister --> OtpStepRegister[Step: otp - Verify Code]
    OtpStepRegister --> NameStep[Step: name - What should we call you?]
    NameStep --> AuthSuccess
    
    ModeChoice -->|Email| EmailInput[Enters Email Address]
    EmailInput --> CheckEmail{User exists in DB?}
    CheckEmail -->|Yes with password| PasswordLogin[Step: email_password - Log In]
    PasswordLogin --> AuthSuccess
    
    CheckEmail -->|No: Unregistered Email| EmailRegister[Step: email_register with Banner<br/>'Ingen profil fundet. Vil du oprette en profil?']
    EmailRegister -->|Skift e-mail| EmailInput
    EmailRegister -->|Enters password & submits| RegisterSuccess[User Created, Logged In]
```

### Risks & Mitigations
- **Risk:** Existing users typing formatted phone numbers (e.g. `12 34 56 78`) failing lookup if stored as `+4512345678`.
  - *Mitigation:* Always pass input through `E164PhoneNumberCast` before querying `User::query()->where('phone', $normalizedPhone)`.
- **Risk:** Extra step annoyance for new phone registrations.
  - *Mitigation:* The confirmation screen has a single, high-contrast primary call-to-action ("Ja, send kode og opret profil") requiring only one deliberate click while completely eliminating wasted SMS messages from typos.

# Testing

### Validation Approach
Automated testing using Pest feature tests will validate both happy paths and failure/edge conditions without relying on manual browser execution.

### Key Scenarios
1. **Existing Phone Login:**
   - Given a database containing a user with phone `+4512345678`.
   - When the user enters `12 34 56 78` and clicks continue.
   - Assert that an SMS OTP is dispatched immediately.
   - Assert that the step advances directly to `otp` without displaying the registration confirmation screen.

2. **Unregistered Phone Registration Prompt:**
   - Given no user exists with phone `+4587654321`.
   - When the user enters `87 65 43 21` and clicks continue.
   - Assert that no SMS OTP is dispatched yet.
   - Assert that the step transitions to `confirm_phone_register`.
   - Assert that the view contains `"Der blev ikke fundet en profil med :phone"` and `"Vil du oprette en profil med dette telefonnummer?"`.
   - When the user clicks `"Ja, send kode og opret profil"`.
   - Assert that the SMS OTP is dispatched and the step transitions to `otp`.

3. **Unregistered Phone Correction:**
   - In `confirm_phone_register`, clicking `"Ret telefonnummer"` returns to `phone` step with the phone input preserved and editable.

4. **Existing Email Login:**
   - Given a user exists with email `jane@example.com` and a password.
   - When `jane@example.com` is entered and submitted.
   - Assert that the step transitions to `email_password`.
   - Assert that no registration message is shown.

5. **Unregistered Email Registration Banner:**
   - Given no user exists with email `new@example.com`.
   - When `new@example.com` is entered and submitted.
   - Assert that the step transitions to `email_register`.
   - Assert that the view displays the banner with `"Der blev ikke fundet en profil med new@example.com"` and asking if they want to create a profile.
   - Assert that the user can either click `"Skift e-mail"` to return or enter a password to register.

### Edge Cases
- **Passwordless Existing Users (e.g. Google Auth signups):**
  - When entering an email of a user that exists but has no password, the existing logic sets their password rather than creating a duplicate user. Ensure this state is treated appropriately as setting a password, not creating a brand new user from scratch.
- **Danish Formatting Invariance:**
  - Phone numbers entered as `20231120`, `20 23 11 20`, or `+4520231120` must all match the same existing user profile.

### Test Changes
- **`tests/Feature/PhoneAuthTest.php`:**
  - Update existing test `'send otp dispatches code and switches to otp step'` to supply an existing user, or verify the new confirmation step for non-existing users.
  - Add feature tests for `confirm_phone_register` rendering, SMS dispatch confirmation, and return-to-edit action.
- **`tests/Feature/EmailPasswordAuthTest.php`:**
  - Add assertions verifying that the informative banner appears when non-existent emails advance to `email_register`.

# Delivery Steps

### ✓ Step 1: Implement user existence detection and confirmation flow in PhoneAuth
The `PhoneAuth` Livewire component accurately distinguishes between existing and new users for both phone and email, managing state for registration confirmation.

- Add helper methods in `App\Livewire\Auth\PhoneAuth` to normalize and look up users by phone using `E164PhoneNumberCast`.
- Update `continueWithEmail()` to set a flag or dedicated notice state (`$isNewEmail = true` or passing context) when no `User` record exists for the provided email.
- Update `sendOtp()` to check whether a user exists for the normalized phone number before dispatching an SMS.
- If the phone user does not exist, pause SMS dispatch and transition to a confirmation step (`confirm_phone_register`) or set a registration confirmation prompt state, preserving rate limits and security.
- Add a dedicated method `confirmRegisterWithPhone(SendPhoneVerificationCode $sender)` that dispatches the SMS OTP once the user confirms they want to create a new profile with the phone number.
- Add a helper method to return to phone entry (`editPhone()`) or email entry (`editEmail()`) seamlessly.

### ✓ Step 2: Add informational confirmation UI and banners in phone-auth Blade view
The authentication view provides clear, reassuring feedback when an account is not found and gives the user explicit choice to register or correct their input.

- Update `resources/views/livewire/auth/phone-auth.blade.php` to render an informational callout banner on the `email_register` step (`"Der blev ikke fundet en profil med :email. Vil du oprette en profil med denne e-mailadresse?"`).
- Implement the phone registration confirmation view/state when a phone number is not found: show a clear card stating `"Der blev ikke fundet en profil med :phone. Vil du oprette en profil med dette telefonnummer?"` with a primary `"Ja, opret profil"` button (which triggers OTP send) and a secondary `"Ret telefonnummer"` button.
- Ensure the header title and subtitle adapt dynamically to give optimal clarity (`"Opret profil"` / `"Create Account"` with friendly explanatory subtext).
- Maintain responsive dark/light mode UI styling consistent with the existing Tailwind design system.

### ✓ Step 3: Add translations and comprehensive Pest test coverage
All user-facing copy is fully translated into Danish and English, and automated Pest tests verify both existing-user and new-user registration flows.

- Add translation keys to `lang/da.json` and `lang/en.json` for all new notices, prompt questions, and button labels.
- Update `tests/Feature/PhoneAuthTest.php` to test that submitting an unregistered phone number displays the confirmation prompt and does not send an SMS until confirmed.
- Update `tests/Feature/PhoneAuthTest.php` to test that submitting a registered phone number sends the OTP immediately without prompting.
- Update `tests/Feature/EmailPasswordAuthTest.php` to verify that submitting an unregistered email displays the informative banner prompting to create a profile.
- Run the full Pest test suite to ensure zero regressions across all 253+ tests.