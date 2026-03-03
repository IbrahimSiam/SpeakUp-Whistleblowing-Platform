# Settings Service

Platform settings and language management service for the SpeakUp Whistleblowing Platform.

## Features

- Platform settings management (key-value store)
- Settings categorization
- Type-safe settings (string, integer, boolean, float, JSON)
- Language management
- Active/inactive language toggling
- RTL language support
- Bulk settings update

## API Endpoints

### Settings

#### Get All Settings
```
GET /api/settings

Response:
{
  "success": true,
  "data": [
    {
      "setting_key": "platform_name",
      "setting_value": "SpeakUp",
      "data_type": "string",
      "category": "general",
      "description": "Platform name",
      "created_at": "2025-01-15 10:00:00",
      "updated_at": "2025-01-15 10:00:00"
    }
  ]
}
```

#### Get Settings as Key-Value
```
GET /api/settings/key-value

Response:
{
  "success": true,
  "data": {
    "platform_name": "SpeakUp",
    "org_name": "Your Organization",
    "max_file_size": 10485760,
    "email_notifications": true
  }
}
```

#### Get Setting by Key
```
GET /api/settings/{key}

Response:
{
  "success": true,
  "data": {
    "setting_key": "platform_name",
    "setting_value": "SpeakUp",
    "data_type": "string",
    ...
  }
}
```

#### Get Settings by Category
```
GET /api/settings/category/{category}

Response:
{
  "success": true,
  "data": [ ... ]
}
```

#### Create or Update Setting
```
POST /api/settings
{
  "setting_key": "platform_name",
  "setting_value": "SpeakUp",
  "data_type": "string",
  "category": "general",
  "description": "Platform name"
}

Response:
{
  "success": true,
  "data": { ... }
}
```

#### Update Setting
```
PATCH /api/settings/{key}
{
  "setting_value": "New Value"
}

Response:
{
  "success": true,
  "data": { ... }
}
```

#### Bulk Update Settings
```
POST /api/settings/bulk
{
  "settings": {
    "platform_name": "SpeakUp",
    "org_name": "Your Organization",
    "email_notifications": true
  }
}

Response:
{
  "success": true,
  "message": "Settings updated successfully"
}
```

#### Delete Setting
```
DELETE /api/settings/{key}

Response:
{
  "success": true,
  "message": "Setting deleted successfully"
}
```

#### Get Categories
```
GET /api/settings/categories

Response:
{
  "success": true,
  "data": ["general", "email", "security", "notifications"]
}
```

### Languages

#### Get All Languages
```
GET /api/languages

Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "code": "en",
      "name": "English",
      "native_name": "English",
      "direction": "ltr",
      "is_active": true,
      "created_at": "2025-01-15 10:00:00",
      "updated_at": "2025-01-15 10:00:00"
    }
  ]
}
```

#### Get Active Languages
```
GET /api/languages/active

Response:
{
  "success": true,
  "data": [ ... ]
}
```

#### Get Language by ID
```
GET /api/languages/{id}

Response:
{
  "success": true,
  "data": { ... }
}
```

#### Create Language
```
POST /api/languages
{
  "code": "ar",
  "name": "Arabic",
  "native_name": "العربية",
  "direction": "rtl",
  "is_active": true
}

Response:
{
  "success": true,
  "data": { ... }
}
```

#### Update Language
```
PATCH /api/languages/{id}
{
  "name": "Updated Name",
  "is_active": false
}

Response:
{
  "success": true,
  "data": { ... }
}
```

#### Toggle Language Active Status
```
PATCH /api/languages/{id}/toggle

Response:
{
  "success": true,
  "data": { ... }
}
```

#### Delete Language
```
DELETE /api/languages/{id}

Response:
{
  "success": true,
  "message": "Language deleted successfully"
}
```

### Health Check
```
GET /health

Response:
{
  "success": true,
  "service": "settings-service",
  "status": "healthy",
  "timestamp": "2025-01-15 10:30:00"
}
```

## Data Types

Settings support the following data types:
- `string` - Text values
- `integer` - Whole numbers
- `boolean` - true/false values
- `float` - Decimal numbers
- `json` - JSON objects/arrays

## Setting Categories

Common categories:
- `general` - General platform settings
- `email` - Email configuration
- `security` - Security settings
- `notifications` - Notification preferences
- `ui` - UI/UX settings

## Environment Variables

```env
DB_HOST=postgres
DB_PORT=5432
DB_USER=postgres
DB_PASSWORD=SecurePassword123!ChangeThis
APP_DEBUG=false
```

## Database

Settings service uses the `settings_db` database with two tables:
- `settings` - Platform settings
- `languages` - Supported languages

## Security

- JWT authentication required for all API endpoints (except health check)
- Type-safe setting values
- Category-based organization
- CORS enabled for cross-origin requests
