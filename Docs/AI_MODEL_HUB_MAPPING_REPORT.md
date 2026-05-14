# AiModelHub Migration: Legacy-to-Modern Feature Mapping

**Date:** 2026-05-14  
**Status:** PHASE 1 Complete | PHASE 2-4 Pending

---

## 2. Legacy Replacement Mapping (GeminiManager → AiModelHub)

| Legacy Feature | Modern Replacement | Status | Notes |
|----------------|-------------------|--------|-------|
| `GeminiKeyManager::generateContent()` | `AiHubOrchestratorService::execute()` | ✅ **REPLACED** | Orchestrator provides multi-provider fallback chains |
| `GeminiKeyManager::getApiKey()` | `MultiKeyProviderDecorator` + `AiApiKey` | ✅ **REPLACED** | Keys loaded from `ai_api_keys` table with persistence |
| `GeminiKeyManager::fetchAvailableModels()` | `AiModelSyncService` / `ai_models` table | ✅ **REPLACED** | Models synced from provider APIs and stored in DB |
| `GeminiKeyManager::rotate()` | `MultiKeyProviderDecorator::markKeyFailure()` + manual rotation via UI | ✅ **REPLACED** | Automatic rotation on 401/429 errors |
| `gemini_api_keys` table | `ai_api_keys` table | ⚠️ **MIGRATION PENDING** | Migration command exists but no data migrated yet |
| `GeminiOperationLog` model | `AiAuditLogger` + `ai_audit_logs` table | ✅ **REPLACED** | Comprehensive audit logging with retention policies |
| `GeminiManager` Livewire UI | New AI Hub management interface (needs implementation) | ❌ **PENDING** | Must create new management UI |
| `AiRetryService` (Legacy) | `AiHubOrchestratorService` fallback chains | ⚠️ **NEEDS REFACTOR** | Currently still uses `GeminiKeyManager` |
| `HasAiMonitoring` trait (Gemini-based) | Updated to use `AiAuditLogger` and `ai_audit_logs` | ⚠️ **NEEDS UPDATE** | Currently uses `GeminiOperationLog` |
| `FooterStatus.php` (Gemini stats) | Should use `AiAuditLogger` and `AiApiKey` health | ⚠️ **NEEDS UPDATE** | Currently uses `GeminiKeyManager` and `GeminiApiKey` |

---

## 3. Integration Audit (Current Usage Map)

### Files Using NEW AiModelHub Components ✅

**Core Services:**
- `app/Services/AiHubOrchestratorService.php` - Central routing and fallback
- `app/Services/AiModelSyncService.php` - Model synchronization
- `app/Services/AiAuditLogger.php` - Audit logging
- `app/Services/AiProviders/` - 15+ provider implementations
- `app/Services/AiProviders/MultiKeyProviderDecorator.php` - Key rotation with DB persistence
- `app/Models/AiProvider.php` - Provider model
- `app/Models/AiModel.php` - Model metadata
- `app/Models/AiApiKey.php` - Encrypted API keys with cooldown
- `app/Models/AiAuditLog.php` - Audit trail
- `app/Models/AiResponse.php` - Response storage
- `app/Models/AiError.php` - Error tracking
- `app/Models/AiModelCapabilities.php` - Model capabilities

**Jobs:**
- `app/Jobs/ProcessAiRequest.php` - Uses `AiHubOrchestratorService`
- `app/Jobs/SyncProviderModels.php` - Uses `AiModelSyncService`
- `app/Jobs/PruneAuditLogs.php` - Uses `AiAuditLogger`

**Agents:**
- `app/Ai/Agents/NexusAgent.php` - Injects `AiHubOrchestratorService`

**Tools:**
- `app/Services/VectorService.php` - Uses `AiHubOrchestratorService` for embeddings

**UI Components (New Hub):**
- `app/Livewire/AiPlayground.php` - Uses `AiHubOrchestratorService` and `AiModelSyncService`

---

### Files Still Using LEGACY Gemini Components ⚠️

**Services:**
- `app/Services/AiRetryService.php` - **STILL USES** `GeminiKeyManager` (must refactor)
- `app/Services/GeminiKeyManager.php` - **LEGACY** (to be deleted)

**Livewire Components:**
- `app/Livewire/GeminiManager.php` - **LEGACY UI** (to be converted to redirect)
- `app/Livewire/SystemSettings.php` - Uses `GeminiApiKey` and `GeminiKeyManager` (must refactor)
- `app/Livewire/FooterStatus.php` - Uses `GeminiKeyManager` and `GeminiApiKey` (must refactor)
- `app/Livewire/SystemMonitor.php` - Uses `GeminiApiKey` (must refactor)
- `app/Livewire/OmniModal.php` - Uses `GeminiKeyManager` (must refactor)
- `app/Livewire/Traits/HasAiMonitoring.php` - Uses `GeminiApiKey` and `GeminiOperationLog` (must refactor)

**Models:**
- `app/Models/GeminiApiKey.php` - **LEGACY** (to be deleted)
- `app/Models/GeminiOperationLog.php` - **LEGACY** (to be deleted)

**Console Commands:**
- `app/Console/Commands/MigrateGeminiKeys.php` - Migration utility (can be removed after migration)

---

## Summary

- **New Hub Integration:** 15+ provider implementations + core services are functional
- **Legacy Dependencies:** 8 Livewire components + 2 services still rely on old Gemini system
- **Critical Path:** Refactor `AiRetryService` and all monitoring/settings UI components to use new Hub
- **Decommission Goal:** Remove all legacy files and drop `gemini_*` tables after verification
