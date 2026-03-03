# Azure Blob Storage Migration Implementation Plan

## Executive Summary

This document outlines the implementation plan for migrating the SpeakUp platform's file storage from local container storage to **Azure Blob Storage**. This migration will provide:

- ✅ **Scalability**: Unlimited storage capacity
- ✅ **Reliability**: 99.9% uptime SLA with automatic redundancy
- ✅ **Security**: Encryption at rest and in transit
- ✅ **Cost-efficiency**: Pay only for what you use
- ✅ **Disaster Recovery**: Automatic backups and geo-replication
- ✅ **Better Organization**: Files organized by report number

---

## Current State Analysis

### Current File Storage Architecture

**Location**: `/var/data/uploads/` inside Docker container

**Current File Naming**:
```
e39021454fd4c93b3340f40ac08ba4cc_1761913860.pdf
d6e53b211ce70eaafc7a3c79b1b72117_1761913867.png
```

**Problems**:
1. ❌ All files stored inside container (deleted if container is removed)
2. ❌ No organization by report number
3. ❌ Single point of failure
4. ❌ No scalability (limited by disk space)
5. ❌ Manual backup required
6. ❌ No CDN support for faster delivery

### Current File Service Capabilities

**Implemented Methods** (in `FileController.php`):
- ✅ `upload()` - Upload files with validation
- ✅ `getById()` - Get file metadata
- ✅ `download()` - Download file (attachment)
- ✅ `view()` - View file inline (browser)
- ✅ `getByReportId()` - Get files by report
- ✅ `getEvidenceByReportId()` - Get evidence files
- ✅ `update()` - Update file metadata
- ✅ `delete()` - Delete file (metadata only, doesn't delete physical file!)
- ✅ `getStats()` - Storage statistics
- ✅ `health()` - Health check

**Missing Implementations**:
- ❌ Physical file deletion (only deletes database record)
- ❌ Batch upload
- ❌ File organization by report number
- ❌ Cloud storage integration

---

## Azure Configuration

### Azure Account Details
```
Account Name: your-storage-account
Region: [To be determined - recommend UAE North for latency]
Storage Type: General Purpose v2
Replication: LRS (Locally Redundant) or GRS (Geo-Redundant)
```

### Container Structure

**Container 1: `report-uploads`**
- Purpose: Store files uploaded during report submission
- Access: Private (require authentication)
- Structure:
  ```
  report-uploads/
    ├── report-72992055/
    │   ├── file-24-document.pdf
    │   └── file-25-screenshot.png
    ├── report-12345678/
    │   └── file-26-evidence.xlsx
  ```

**Container 2: `evidence-files`**
- Purpose: Store evidence files uploaded by compliance team
- Access: Private (require authentication)
- Structure:
  ```
  evidence-files/
    ├── report-72992055/
    │   ├── file-100-investigation-notes.pdf
    │   └── file-101-interview-recording.mp3
  ```

### Environment Variables (Already Added to .env)
```bash
AZURE_STORAGE_ACCOUNT_NAME=your-storage-account
AZURE_STORAGE_ACCOUNT_KEY=[CONFIGURED]
AZURE_STORAGE_CONNECTION_STRING=[CONFIGURED]
AZURE_STORAGE_CONTAINER_UPLOADS=report-uploads
AZURE_STORAGE_CONTAINER_EVIDENCE=evidence-files
AZURE_STORAGE_USE_BLOB=true
AZURE_STORAGE_PUBLIC_ACCESS=false
STORAGE_FALLBACK_LOCAL=true
STORAGE_PATH=/var/data/uploads/
```

---

## Implementation Plan

### Phase 1: Azure Setup & Dependencies (15 min)

**1.1 Create Azure Containers**
- [ ] Login to Azure Portal
- [ ] Navigate to Storage Account: `your-storage-account`
- [ ] Create container: `report-uploads` (Private access)
- [ ] Create container: `evidence-files` (Private access)
- [ ] Verify containers are created

**1.2 Install Azure SDK for PHP**
```bash
# Update file-service composer.json
cd services/file-service
composer require microsoft/azure-storage-blob
```

**1.3 Update Dockerfile**
- Add Azure SDK to file-service Dockerfile
- Rebuild file-service image

---

### Phase 2: Create Storage Service Abstraction (30 min)

**2.1 Create Storage Interface**

Create: `services/file-service/src/Services/StorageInterface.php`

```php
<?php
namespace App\Services;

interface StorageInterface
{
    public function upload(string $filePath, string $destination): bool;
    public function download(string $path): ?string;
    public function delete(string $path): bool;
    public function exists(string $path): bool;
    public function getUrl(string $path): string;
    public function getSize(string $path): int;
}
```

**2.2 Create Local Storage Service**

Create: `services/file-service/src/Services/LocalStorageService.php`

- Implements `StorageInterface`
- Handles local file operations
- Used as fallback if Azure fails

**2.3 Create Azure Blob Storage Service**

Create: `services/file-service/src/Services/AzureBlobStorageService.php`

- Implements `StorageInterface`
- Uses Azure SDK for blob operations
- Organizes files by report number
- Methods:
  - `upload()` - Upload to Azure blob
  - `download()` - Download from Azure blob
  - `delete()` - Delete from Azure blob
  - `exists()` - Check if blob exists
  - `getUrl()` - Get SAS URL for blob
  - `getSize()` - Get blob size

**2.4 Create Storage Factory**

Create: `services/file-service/src/Services/StorageFactory.php`

```php
<?php
namespace App\Services;

class StorageFactory
{
    public static function create(): StorageInterface
    {
        $useBlob = getenv('AZURE_STORAGE_USE_BLOB') === 'true';

        if ($useBlob) {
            try {
                return new AzureBlobStorageService();
            } catch (\Exception $e) {
                error_log('Azure Blob initialization failed: ' . $e->getMessage());
                // Fallback to local
                return new LocalStorageService();
            }
        }

        return new LocalStorageService();
    }
}
```

---

### Phase 3: Update File Controller (20 min)

**3.1 Update FileController Constructor**

```php
private StorageInterface $storage;

public function __construct()
{
    $this->fileModel = new File();
    $this->storage = StorageFactory::create();
    // ... rest of constructor
}
```

**3.2 Update upload() Method**

Current flow:
1. Validate file
2. Generate unique name
3. Move file to local storage
4. Save metadata to database

New flow:
1. Validate file
2. Generate unique name with report structure
3. **Upload to Azure Blob Storage** (or local fallback)
4. Save metadata to database with blob path

**3.3 Update download() Method**

Current flow:
1. Get file metadata from database
2. Read file from local disk
3. Return file content

New flow:
1. Get file metadata from database
2. **Download from Azure Blob Storage** (or local fallback)
3. Return file content

**3.4 Update delete() Method**

Current issue: Only deletes database record, NOT physical file!

New flow:
1. Get file metadata from database
2. **Delete physical file from Azure Blob Storage** (or local)
3. Delete database record
4. Add soft delete support (mark as deleted, keep for 30 days)

**3.5 Update view() Method**

- Similar to download() but with inline disposition
- Use Azure SAS URLs for direct browser access (optional optimization)

---

### Phase 4: Update File Naming & Organization (15 min)

**4.1 New File Path Structure**

```php
// OLD (flat structure):
$storedName = bin2hex(random_bytes(16)) . '_' . time() . '.' . $extension;
$filePath = 'uploads/' . $storedName;

// NEW (organized by report):
$reportNumber = $data['report_number'] ?? 'temp';
$fileId = $insertedId; // from database
$safeFileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
$storedName = "file-{$fileId}-{$safeFileName}";
$blobPath = "report-{$reportNumber}/{$storedName}";
```

**4.2 Update Database Schema**

Add new column to `files` table:
```sql
ALTER TABLE files ADD COLUMN blob_path VARCHAR(500);
ALTER TABLE files ADD COLUMN storage_type VARCHAR(20) DEFAULT 'local'; -- 'local' or 'azure'
```

Migration file: `database/migrations/10-azure-blob-storage.sql`

---

### Phase 5: Migration of Existing Files (30 min)

**5.1 Create Migration Script**

Create: `scripts/migrate-to-azure-blob.php`

```php
<?php
// Script to migrate existing files from local to Azure Blob Storage

// 1. Get all files from database
// 2. For each file:
//    - Read from local storage
//    - Determine report number
//    - Upload to Azure with new path structure
//    - Update database with blob_path and storage_type
//    - Log success/failure
// 3. Generate migration report
```

**5.2 Migration Steps**

1. Run migration script in test mode (dry run)
2. Review migration report
3. Run actual migration
4. Verify files in Azure Portal
5. Test download/view functionality
6. Keep local files as backup for 7 days

---

### Phase 6: Enhanced File Management Features (20 min)

**6.1 Batch Upload**

Add new endpoint: `POST /api/files/batch-upload`

- Upload multiple files at once
- Return array of file IDs
- Atomic operation (all succeed or all fail)

**6.2 Batch Delete**

Add new endpoint: `DELETE /api/files/batch-delete`

- Delete multiple files at once
- Soft delete by default
- Hard delete after 30 days

**6.3 File Preview/Thumbnails**

Add new endpoint: `GET /api/files/{id}/thumbnail`

- Generate thumbnail for images
- Use Azure Blob Storage thumbnail feature
- Cache thumbnails

**6.4 Direct Upload URL (Optimization)**

Add new endpoint: `POST /api/files/upload-url`

- Generate SAS URL for direct browser-to-Azure upload
- Bypass PHP upload (faster for large files)
- Webhook callback when upload completes

---

### Phase 7: Testing & Validation (30 min)

**7.1 Unit Tests**

Test cases:
- [ ] Upload to Azure Blob Storage
- [ ] Download from Azure Blob Storage
- [ ] Delete from Azure Blob Storage
- [ ] Fallback to local storage when Azure fails
- [ ] File path organization by report number
- [ ] SAS URL generation

**7.2 Integration Tests**

Test scenarios:
- [ ] Submit report with file upload (form upload)
- [ ] Upload evidence file (compliance portal)
- [ ] View file in browser
- [ ] Download file
- [ ] Delete file
- [ ] Multiple file upload
- [ ] Large file upload (10MB)

**7.3 Load Testing**

- Test concurrent uploads (10 users)
- Test large file uploads (multiple 10MB files)
- Measure Azure Blob latency vs local storage

---

### Phase 8: Monitoring & Logging (15 min)

**8.1 Add Logging**

Log all storage operations:
```php
// Example log format
[2025-10-31 12:45:00] STORAGE: Upload to Azure | File: file-24-doc.pdf | Report: 72992055 | Size: 264KB | Duration: 850ms | Status: SUCCESS
```

**8.2 Add Metrics**

Track:
- Upload success/failure rate
- Average upload time
- Storage usage per container
- Failed operations (trigger alerts)

**8.3 Health Check**

Update `/health` endpoint:
- Check Azure Blob connection
- Check container accessibility
- Report storage usage

---

## File Organization Examples

### Before (Current - Flat Structure)
```
/var/data/uploads/
  ├── e39021454fd4c93b3340f40ac08ba4cc_1761913860.pdf
  ├── d6e53b211ce70eaafc7a3c79b1b72117_1761913867.png
  ├── 069ab47faf5bdf7b45e20f381868e3ef_1761913423.pdf
  └── ... (mixed files from all reports)
```

### After (Azure Blob - Organized by Report)
```
report-uploads/
  ├── report-72992055/
  │   ├── file-24-SAML_traces_guide.pdf
  │   └── file-25-screenshot.png
  ├── report-12345678/
  │   ├── file-30-invoice.pdf
  │   ├── file-31-contract.docx
  │   └── file-32-evidence.xlsx
  └── report-98765432/
      └── file-40-photo.jpg

evidence-files/
  ├── report-72992055/
  │   ├── file-100-investigation-notes.pdf
  │   └── file-101-interview-recording.mp3
  └── report-12345678/
      └── file-200-audit-report.xlsx
```

---

## Rollback Plan

If issues occur during migration:

**Option 1: Disable Azure, Use Local**
```bash
# Update .env
AZURE_STORAGE_USE_BLOB=false
STORAGE_FALLBACK_LOCAL=true

# Restart file-service
docker-compose restart file-service
```

**Option 2: Restore from Backup**
```bash
# Restore local files from backup
docker cp backups/uploads_backup.tar.gz speakup-file-service:/var/data/
docker exec speakup-file-service tar -xzf /var/data/uploads_backup.tar.gz -C /var/data/
```

---

## Cost Estimation

### Azure Blob Storage Pricing (UAE North Region - Approximate)

**Storage Costs**:
- Hot tier: $0.018 per GB/month
- Cool tier: $0.01 per GB/month (for old reports)

**Transaction Costs**:
- Write operations: $0.05 per 10,000 operations
- Read operations: $0.004 per 10,000 operations

**Example Monthly Cost** (1000 reports/month, 5 files per report, 2MB avg):
- Storage: 10GB × $0.018 = $0.18/month
- Uploads: 5000 × $0.05/10000 = $0.025
- Downloads: 15000 × $0.004/10000 = $0.006
- **Total: ~$0.21/month** (negligible!)

**Benefits vs Local Storage**:
- ✅ No server disk space needed
- ✅ Automatic backups included
- ✅ Geo-redundancy included
- ✅ 99.9% uptime SLA
- ✅ Scalable to millions of files

---

## Timeline

| Phase | Duration | Tasks |
|-------|----------|-------|
| Phase 1 | 15 min | Azure setup, SDK installation |
| Phase 2 | 30 min | Storage service abstraction |
| Phase 3 | 20 min | Update FileController |
| Phase 4 | 15 min | File naming & organization |
| Phase 5 | 30 min | Migrate existing files |
| Phase 6 | 20 min | Enhanced features |
| Phase 7 | 30 min | Testing & validation |
| Phase 8 | 15 min | Monitoring & logging |
| **Total** | **~3 hours** | End-to-end implementation |

---

## Success Criteria

- [ ] All new uploads go to Azure Blob Storage
- [ ] Files organized by report number in Azure containers
- [ ] View and Download work correctly from Azure
- [ ] Delete removes physical file from Azure
- [ ] Existing files migrated successfully (100% success rate)
- [ ] Fallback to local storage works if Azure unavailable
- [ ] No downtime during migration
- [ ] Upload/download speed acceptable (<2 seconds for 10MB file)
- [ ] Zero file loss during migration
- [ ] All tests passing

---

## Security Considerations

1. **Access Control**
   - Private containers (no public access)
   - SAS tokens with expiration (if using direct upload)
   - JWT authentication required for all endpoints

2. **Encryption**
   - Encryption at rest (Azure default)
   - TLS 1.2+ for data in transit
   - Secure storage account keys in .env (not in code)

3. **Auditing**
   - Log all upload/delete operations
   - Track who accessed which files
   - Enable Azure diagnostic logging

4. **Data Retention**
   - Soft delete (30 days)
   - Azure Blob soft delete feature
   - Lifecycle policies for old files (move to cool tier after 90 days)

---

## Next Steps

1. **Review this plan** - Approve or request changes
2. **Create Azure containers** - `evidence-files` container
3. **Begin implementation** - Phases 1-8
4. **Test in development** - Validate all functionality
5. **Migrate production** - Execute migration script
6. **Monitor** - Watch logs and metrics for issues

---

## Questions to Answer Before Implementation

1. ✅ Azure account name: `your-storage-account`
2. ✅ Storage key: Configured in .env
3. ✅ Container 1 created: `report-uploads`
4. ⏳ Container 2 created: `evidence-files` (pending)
5. ❓ Azure region: UAE North? (recommend for low latency)
6. ❓ Replication: LRS (local) or GRS (geo-redundant)?
7. ❓ Lifecycle policy: Move old files to cool tier after 90 days?
8. ❓ Migration window: When should we migrate existing files?
9. ❓ Should we delete local files after migration or keep as backup?

---

**Document Version**: 1.0
**Last Updated**: 2025-10-31
**Author**: Claude Code
**Status**: Ready for Review
