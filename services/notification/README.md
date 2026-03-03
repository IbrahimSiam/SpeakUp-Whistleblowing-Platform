# Notification Service

Email notification service for the SpeakUp Whistleblowing Platform.

## Features

- Email subscription management
- Email verification
- Notification queue system
- Report update notifications
- New message notifications
- Unsubscribe functionality
- Notification logging and statistics

## API Endpoints

### Public Endpoints

#### Subscribe to Notifications
```
POST /api/notifications/subscribe
{
  "email": "user@example.com",
  "report_number": "12345678"
}
```

#### Verify Email
```
GET /api/notifications/verify/{token}
```

#### Unsubscribe
```
GET /api/notifications/unsubscribe/{token}
```

### Internal Endpoints

#### Notify Report Subscribers
```
POST /api/notifications/notify
{
  "report_number": "12345678",
  "type": "report_update",
  "message": "Your report has been updated"
}
```

#### Process Queue
```
POST /api/notifications/process-queue
{
  "batch_size": 10
}
```

#### Get Queue Statistics
```
GET /api/notifications/queue/stats
```

#### Get Logs
```
GET /api/notifications/logs?type=report_update&status=sent&limit=50
```

#### Test Email Configuration
```
GET /api/notifications/test
```

### Health Check
```
GET /health
```

## Environment Variables

Required environment variables:

```env
# Database
DB_HOST=postgres
DB_PORT=5432
DB_NAME=notification_db
DB_USER=postgres
DB_PASSWORD=secret

# SMTP Configuration
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=smtp-password
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=SpeakUp Platform
SMTP_SECURE=tls
SMTP_AUTH=true

# Application
APP_URL=http://localhost:8080
APP_DEBUG=false

# CORS
CORS_ALLOWED_ORIGINS=*
CORS_ALLOWED_METHODS=GET,POST,PUT,PATCH,DELETE,OPTIONS
CORS_ALLOWED_HEADERS=Content-Type,Authorization,X-Requested-With
```

## Database Tables

### email_subscriptions
Stores email subscription information for reports.

### notification_queue
Queue for pending email notifications.

### notification_log
Logs all sent and failed notifications.

## Email Templates

The service includes pre-built HTML email templates for:
- Email verification
- Report update notifications
- New message notifications
- Unsubscribe confirmations

## Running the Service

### Using Docker

```bash
docker-compose up notification-service
```

### Local Development

```bash
# Install dependencies
composer install

# Start server
composer start
```

The service will run on port 3005.

## Testing

```bash
composer test
```

## Notification Queue Processing

The notification queue should be processed regularly using a cron job or scheduler:

```bash
curl -X POST http://localhost:3005/api/notifications/process-queue \
  -H "Content-Type: application/json" \
  -d '{"batch_size": 20}'
```

Recommended: Run every minute or as needed based on email volume.

## Dependencies

- PHP 8.2+
- PostgreSQL
- PHPMailer for email sending
- Slim Framework for REST API
- Dotenv for environment configuration

## Security Considerations

- Email addresses are stored securely
- Verification tokens are randomly generated
- Unsubscribe tokens are unique per subscription
- SMTP credentials should be kept secure
- Rate limiting should be implemented on subscribe endpoint

## Integration

Other services can trigger notifications by calling the `/api/notifications/notify` endpoint with the appropriate report number and message.

Example from Report Service:
```php
$client = new GuzzleHttp\Client();
$response = $client->post('http://notification-service:3005/api/notifications/notify', [
    'json' => [
        'report_number' => '12345678',
        'type' => 'report_update',
        'message' => 'Your report status has been updated to: Under Review'
    ]
]);
```

## Monitoring

- Check queue statistics: `GET /api/notifications/queue/stats`
- View recent logs: `GET /api/notifications/logs?limit=100`
- Health check: `GET /health`

## Troubleshooting

### Emails not sending
1. Check SMTP configuration
2. Test connection: `GET /api/notifications/test`
3. Check queue status: `GET /api/notifications/queue/stats`
4. Review logs: `GET /api/notifications/logs?status=failed`

### Queue backing up
1. Increase processing frequency
2. Increase batch size in queue processing
3. Check SMTP server performance
4. Review failed notifications for patterns

## Support

For issues and questions, refer to the main project documentation.

---

**Version**: 1.0
**Port**: 3005
**Last Updated**: 2025-10-22
