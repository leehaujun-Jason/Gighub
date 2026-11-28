# GigHub technical debt

## Messaging schema parity

`app/Repositories/MessageRepository.php` reads and writes `chat_read_watermarks` for bid-scoped unread tracking. The table is absent from `database/schema.sql` and the checked-in migrations. Live schema parity remains unverified. A fresh install from the repository needs this dependency reconciled before unread tracking can be verified.
