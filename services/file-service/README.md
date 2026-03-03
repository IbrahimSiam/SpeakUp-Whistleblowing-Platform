# File Service

File upload, storage, and management service for the SpeakUp Whistleblowing Platform.

## Features

- File upload with validation
- File download
- File metadata management
- Evidence file tracking
- Storage statistics
- Support for multiple file types (documents, images, archives)
- File size limits (10MB max)
- Soft delete functionality

## API Endpoints

### Upload File
```
POST /api/files/upload
Content-Type: multipart/form-data

Fields:
- file: File (required)
- report_id: integer (optional)
- uploaded_by: integer (optional)
- file_type: string (optional)
- is_evidence: boolean (optional)

Response:
{
  "success": true,
  "data": {
    "id": 1,
    "file_name": "unique_filename.pdf",
    "original_name": "document.pdf",
    "file_path": "uploads/unique_filename.pdf",
    "file_size": 123456,
    "mime_type": "application/pdf",
    "file_type": "document",
    "is_evidence": false,
    "created_at": "2025-01-15 10:30:00"
  }
}
```

### Get File by ID
```
GET /api/files/{id}

Response:
{
  "success": true,
  "data": {
    "id": 1,
    "file_name": "unique_filename.pdf",
    "original_name": "document.pdf",
    ...
  }
}
```

### Download File
```
GET /api/files/{id}/download

Response: File download
```

### Get Files by Report ID
```
GET /api/files/report/{reportId}

Response:
{
  "success": true,
  "data": {
    "files": [...],
    "total": 5
  }
}
```

### Get Evidence Files by Report ID
```
GET /api/files/report/{reportId}/evidence

Response:
{
  "success": true,
  "data": {
    "files": [...],
    "total": 2
  }
}
```

### Update File Metadata
```
PATCH /api/files/{id}
{
  "file_type": "evidence",
  "is_evidence": true,
  "description": "Supporting evidence"
}

Response:
{
  "success": true,
  "data": { ... }
}
```

### Delete File
```
DELETE /api/files/{id}

Response:
{
  "success": true,
  "message": "File deleted successfully"
}
```

### Get Storage Statistics
```
GET /api/files/stats

Response:
{
  "success": true,
  "data": {
    "total_files": 150,
    "total_size": 52428800,
    "reports_with_files": 45,
    "evidence_files": 30
  }
}
```

### Health Check
```
GET /health

Response:
{
  "success": true,
  "service": "file-service",
  "status": "healthy",
  "timestamp": "2025-01-15 10:30:00"
}
```

## Supported File Types

### Documents
- PDF (.pdf)
- Microsoft Word (.doc, .docx)
- Microsoft Excel (.xls, .xlsx)
- Plain Text (.txt)

### Images
- JPEG (.jpg, .jpeg)
- PNG (.png)
- GIF (.gif)

### Archives
- ZIP (.zip)

## File Size Limits

- Maximum file size: 10MB

## Environment Variables

```env
DB_HOST=postgres
DB_PORT=5432
DB_USER=postgres
DB_PASSWORD=SecurePassword123!ChangeThis
APP_DEBUG=false
```

## Storage

Files are stored in `/storage/uploads/` directory with unique filenames to prevent conflicts.

## Security

- JWT authentication required for all API endpoints (except health check)
- File type validation
- File size validation
- Soft delete for file records
- Secure file storage with unique filenames
