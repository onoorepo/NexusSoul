# NexusSoul Error Fix Plan

**Project**: NexusSoul (Square Ltd)  
**Base URL**: https://os.square-ltd.com/ns/  
**Error Source**: Browser console Alpine.js / CSP / 500 errors across multiple pages  

---

## 📋 Error Summary

1. **Alpine.js Expression Errors** (pages: contacts, tasks, nexus-live, nexus-web, monitor, gemini-manager, settings)
   - `Undefined variable: footerLoaderComponent`
   - `Undefined variable: init`
   - `Undefined variable: isCompact / currentAction / percent / actions / getProgressClasses`
   - `CSP Parser Error: Expected PUNCTUATION ":" but got PUNCTUATION "("`

2. **CSP Media Violation** (all pages)
   - Loading media from `data:audio/wav;base64,...` blocks `default-src 'self'`

3. **500 Internal Server Error**
   - GET `/ns/contacts/12` returns 500 (likely due to Contact model helper null handling)

4. **Alpine Expression Errors in nexus-web**
   - `Undefined variable: window` from `@entangle` usage
   - CSP Parser Error on `setTimeout(function() {...})` in `x-init`

---

## 🎯 Root Causes

- **Footer**: Inline `x-data` object with method definitions violates Alpine's CSP grammar; function name mismatch (`footerLoaderComponent` vs `window.footerLoader`).
- **Nexus Web**: Inline function expression in `x-init` triggers CSP parser; `@entangle` compiles to `window.Livewire.find(...)` which is disallowed under CSP.
- **Toast**: Data URI audio triggers CSP media-src violation.
- **Contact Model**: `getSocialHandle()`, `getPreference()`, `getTrait()` fail on fresh Contact (null arrays) causing 500.

---

## 📁 Plan Overview

**Total Parts**: 5  
**Dependencies**: Part 1 must run before Part 3 (global function must exist). Other parts independent but recommended order: 1 → 2 → 3 → 4 → 5 → 6.

Each part contains:
- Target file(s)
- Exact changes (line numbers, code snippets)
- Verification steps

---

## 🔧 Part 1: Global JS Utilities (`resources/js/app.js`)

**Goal**: Fix `isCompact` default, add `scrollToBottom` utility, prepare for audio removal.

**Changes**:
1. **Line 15**: Change `isCompact: false,` → `isCompact: true,` (to preserve original compact UI behavior).
2. **After line 122** (after `window.footerLoader = ...`): Add global helper:

```javascript
// Scroll helper for CSP-compliant x-init usage
window.scrollToBottom = function(el) {
    setTimeout(function() {
        el.scrollTop = el.scrollHeight;
    }, 500);
};
```

3. (Optional comment) Mark that audio data URI removal will happen in Part 4; no action here.

**Verification**: Open browser console → type `typeof scrollToBottom` should return `"function"`.

---

## 🔧 Part 2: Footer Component Fix (`resources/views/livewire/components/footer.blade.php`)

**Goal**: Use correct global function and remove nested x-data block that breaks CSP.

**Changes**:

- **Line 1**: Replace `x-data="footerLoaderComponent()"` with `x-data="footerLoader()"`.
- **Line 1**: Keep `x-init="init()"` unchanged (calls component's init method).
- **Line 2**: Remove `x-data="{ ... }"` attribute entirely. The entire block from line 2 to line 74 is one big `x-data` attribute with an inline object literal. Keep the `<div>` and all its inner HTML, but strip only the `x-data="..."` part.

  *Before*:
  ```html
  <div class="..." x-data="{
      percent: 100,
      currentStep: 'System Ready.',
      ...
  }">
  ```

  *After*:
  ```html
  <div class="...">
  ```

**Verification**:
- Load any page (e.g. /contacts). Footer should render without Alpine errors.
- Progress bar should function (update on system events).

---

## 🔧 Part 3: Nexus Web Chat Fixes (`resources/views/livewire/nexus-web.blade.php`)

**Two changes required**:

### 3A: Fix scroll initialization (around line 263)
Replace inline `setTimeout(function() {...})` with CSP-safe call.

- **Line 263**: Change
  ```blade
  x-init="setTimeout(function() { $el.scrollTop = $el.scrollHeight }, 500)"
  ```
  to
  ```blade
  x-init="scrollToBottom($el)"
  ```

### 3B: Fix loading overlay entanglement (line 636)
Replace `@entangle` with `$wire.entangle` to avoid `window` reference.

- **Line 636**: Change
  ```blade
  x-data="{ loadingMessages: @entangle('loadingMessages') }"
  ```
  to
  ```blade
  x-data="{ loadingMessages: $wire.entangle('loadingMessages') }"
  ```

**Verification**:
- Open `/ns/nexus-web`, open a conversation. Chat should auto-scroll to bottom on load.
- Loading overlay should appear/disappear without JS errors.

---

## 🔧 Part 4: Toast Notifications Audio (`resources/js/toast-notifications.js`)

**Goal**: Remove data URI media to satisfy CSP `media-src` (or allow via CSP, but prefer code change).

**Changes**:
1. **Remove line 10**: Delete `const notificationAudio = new Audio('data:audio/wav;base64,...');`
2. **Simplify `playNotificationSound()`** (lines 30-53):
   - Keep only the `AudioContext` oscillator implementation.
   - Remove the nested `try { ... } catch(e2) {}` fallback that uses `notificationAudio`.

   Simplified function:
   ```javascript
   function playNotificationSound() {
       try {
           const volume = localStorage.getItem('nexusNotificationVolume') || 0.8;
           const AudioCtx = window.AudioContext || window.webkitAudioContext;
           if (AudioCtx) {
               const ctx = new AudioCtx();
               const osc = ctx.createOscillator();
               const gain = ctx.createGain();
               osc.connect(gain);
               gain.connect(ctx.destination);
               osc.frequency.value = 800;
               gain.gain.value = parseFloat(volume) * 0.15;
               osc.type = 'sine';
               osc.start();
               osc.stop(ctx.currentTime + 0.15);
           }
       } catch(e) {}
   }
   ```
   (You can delete lines 48-52 that referenced `notificationAudio`.)

**Verification**:
- Trigger a toast notification. Should hear sound (if volume not muted) and no CSP media violation in console.

---

## 🔧 Part 5: Contact Model Null Safety (`app/Models/Contact.php`)

**Goal**: Prevent errors when Contact is a fresh instance (missing DB record) by making helper methods null-safe.

**Changes**:

Update three methods:

- **getSocialHandle** (around line 102):

```php
public function getSocialHandle(string $platform): ?string
{
    if (!is_array($this->social_handles)) {
        return null;
    }
    return $this->social_handles[$platform] ?? null;
}
```

- **getPreference** (line 107):

```php
public function getPreference(string $key, mixed $default = null): mixed
{
    if (!is_array($this->preferences)) {
        return $default;
    }
    return $this->preferences[$key] ?? $default;
}
```

- **getTrait** (line 112):

```php
public function getTrait(string $key, mixed $default = null): mixed
{
    if (!is_array($this->character_traits)) {
        return $default;
    }
    return $this->character_traits[$key] ?? $default;
}
```

**Verification**:
- Visit `/ns/contacts/99999` (non-existent ID). Should NOT throw 500; page should render with "Unknown Entity" or empty data gracefully.

---

## 🔧 Part 6: Post-Fix Verification & Cache Clear

**Goal**: Ensure all changes take effect and no JS errors remain.

**Steps**:

1. **Clear Laravel caches** (run in project root):
   ```bash
   php artisan optimize:clear
   php artisan view:clear
   php artisan cache:clear
   ```
2. **Recompile front-end assets** if using Vite in production:
   ```bash
   npm run build   # or npm run prod
   ```
   In dev, Vite hot-reload picks up changes automatically.
3. **Open each affected page** in browser, check console:
   - `/ns/contacts`
   - `/ns/contacts/<any-id>`
   - `/ns/tasks`
   - `/ns/nexus-live`
   - `/ns/nexus-web`
   - `/ns/monitor`
   - `/ns/gemini-manager`
   - `/ns/settings`

   Confirm **no Alpine Expression errors**, **no CSP parser errors**, **no media CSP violations**.

4. **Test interactive features**:
   - Footer progress bar responds to system events (mocked via Echo or manual trigger).
   - Nexus Web chat scrolls to bottom, loading overlay works.
   - Toast notifications play sound ( oscillator beep ).

5. **Record a brief report** of any remaining issues.

---

## 📦 Files Modified

| # | File | Changes |
|---|------|---------|
| 1 | `resources/js/app.js` | isCompact tweak, add scrollToBottom |
| 2 | `resources/views/livewire/components/footer.blade.php` | Correct x-data, remove nested x-data |
| 3 | `resources/views/livewire/nexus-web.blade.php` | Fix x-init & @entangle |
| 4 | `resources/js/toast-notifications.js` | Remove data URI audio |
| 5 | `app/Models/Contact.php` | Null checks in getters |
| 6 | (optional) `routes/web.php` | No change needed |

---

## ⚠️ Notes & Caveats

- **CSP Parser**: Alpine's CSP mode blocks inline function definitions and direct `window` access. All such patterns are removed or moved to global functions.
- **Audio fallback**: Rely solely on Web Audio API oscillator; no external/embedded audio files.
- **Footer state**: `isCompact: true` matches original design (compact when idle).
- **Scroll delay**: 500ms retained for content rendering; can be tuned.

---

## ✅ Completion Criteria

- Zero Alpine Expression / CSP Parser errors across all listed pages.
- No `data:` media loads in Network tab (audio removed).
- 404/500 on `/contacts/{id}` for missing contact should return graceful page (not error 500).
- UI functionality intact (footer progress, chat scroll, toast sound).

---

*End of Plan*
