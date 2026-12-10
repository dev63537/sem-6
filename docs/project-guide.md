# Krishna Wedding Studio project guide

## Architecture

```mermaid
flowchart LR
    Visitor[Visitor browser] --> Public[PHP public pages]
    Owner[Owner browser] --> Dashboard[PHP owner area]
    Public --> Common[Session, validation, and PDO]
    Dashboard --> Common
    Common --> DB[(MySQL)]
    Dashboard --> Files[(Private image uploads)]
    Public --> Media[Controlled media route]
    Media --> DB
    Media --> Files
```

The browser receives rendered HTML. PHP checks each request and sends a prepared statement through PDO. PDO sends SQL and its parameter data separately. The records live in MySQL so the public form and owner dashboard see the same data.

## Entity relationships

```mermaid
erDiagram
    CUSTOMERS ||--o{ BOOKINGS : requests
    PACKAGES o|--o{ BOOKINGS : selected_for
    BOOKINGS ||--o{ PAYMENTS : receives
    GALLERY_CATEGORIES ||--o{ GALLERY_ALBUMS : groups
    GALLERY_ALBUMS ||--o{ GALLERY_IMAGES : contains
    ADMINS o|--o{ ACTIVITY_LOGS : records
    SERVICES {
      int id PK
      string slug
    }
    TESTIMONIALS {
      int id PK
      int rating
    }
    ENQUIRIES {
      int id PK
      string status
    }
    SETTINGS {
      string name PK
      string value
    }
```

A package selection is optional. Payments have their own amount and payment date, independent of the booking’s quote. A database unique constraint reserves each confirmed or completed event date for one booking. The owner can review multiple pending requests for that date before confirming one.

## Data flow

```mermaid
flowchart TD
    Guest[Visitor] -->|Event and contact details| Validate[Validate and verify form]
    Validate -->|Pending request| Booking[(Bookings and customers)]
    Validate -->|Enquiry| Enquiry[(Enquiries)]
    Validate -->|Reference or receipt message| Guest
    Booking --> Owner[Studio owner]
    Enquiry --> Owner
    Owner -->|New status| Booking
    Owner -->|Manual receipt| Payments[(Payments)]
    Payments --> Report[Revenue and balance reports]
    Owner -->|Prepared message| Contact[WhatsApp or email client]
```

## Use cases

```mermaid
flowchart LR
    Visitor[Visitor] --> Browse[Browse and switch language]
    Visitor --> Book[Request booking]
    Visitor --> Ask[Send enquiry]
    Owner[Studio owner] --> Manage[Review bookings and enquiries]
    Owner --> Publish[Publish gallery, services, packages, and reviews]
    Owner --> Pay[Record a payment and issue a receipt]
    Owner --> Reports[Filter and export reports]
```

## Demonstration and test checklist

| Module | Run the check | Expected result |
| --- | --- | --- |
| Public pages | Open every public route. Switch to Gujarati, then go to Packages. | The page retains Gujarati and shows Gujarati content. |
| Navigation and gallery | Open the mobile menu. Select a gallery category, open an album, then open a photo and press Escape. | The navigation works and the photo preview opens and closes. |
| Packages | Select a sample package and request a booking. Open Enquire on the same package. | Booking selects the package and Enquire pre-fills the subject. |
| Bookings | Submit an invalid mobile number, then a valid request on a future date. Replay the same submission. | An invalid request shows a message. The valid request saves once and returns the same reference. |
| Approval | Confirm the booking in the owner area. Request the same date again. | The first booking is confirmed. A new public request for the reserved date is blocked. |
| Enquiries | Submit an enquiry, open it as the owner, and mark it replied after handling it. | The message and updated state appear in the owner area. |
| Payments | Quote a booking, record an advance, then view its receipt and the Revenue CSV. | They reflect the received amount. The receipt shows the remaining balance. |
| Content | Add or edit a service, then deactivate it. Publish a testimonial. | The public site reflects the changes. |
| Gallery | Upload two images, set one as the cover, edit its caption, then hide the album. | Images can be managed in the owner area. Hidden albums and their uploads are inaccessible to visitors. |
| Settings | Configure the production URL, then request the sitemap. | Sitemap URLs use the setting. |
| Owner access | Sign out and open a report directly. Change the password and sign in again. | A visitor sees sign-in. The new password works. |
| Privacy | Make direct requests to configuration, SQL, and upload paths. | They return 403 or 404. |

Run demonstrations against a test database. Use example.invalid addresses and a representative test phone number. The Cloud checks used PHP 8.4, MariaDB 11.8, and headless Chromium. Test hosted paths, TLS, mail availability, and the production map on the selected host during deployment.

## College report outline

1. Abstract, problem statement, and project objectives.
2. Requirements, actors, and scope.
3. Technology choices and system architecture.
4. Database relationships and data flow.
5. Public-page design and accessibility.
6. Owner features, privacy, and security controls.
7. Test cases, screenshots, and findings.
8. Shared-hosting deployment, limitations, and future work.
