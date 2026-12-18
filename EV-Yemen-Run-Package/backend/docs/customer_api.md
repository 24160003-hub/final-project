# Customer API v1

Base path: `/api/customer/v1`

## Smart assistant

| Method | Path | Auth | Purpose |
|---|---|---:|---|
| POST | `/api/ai-assistant/chat` | No | Send `message`, optional prior `messages` (`role`, `content`) and `vehicle_model`; returns an Arabic Groq answer in `reply`. Limited to 20 requests per minute. |

Configure `GROQ_API_KEY`, optionally `GROQ_BASE_URL` (`https://api.groq.com/openai/v1` by default), and `GROQ_MODEL` (`llama-3.3-70b-versatile` by default) in the backend `.env`, then run `php artisan config:clear` if configuration is cached. The endpoint uses the OpenAI-compatible Chat Completions API; if the key is absent or Groq is unreachable, it returns an Arabic 503 response. The system prompt avoids inventing station locations or availability because this endpoint does not query live station data.

Protected routes require a Sanctum token in `Authorization: Bearer <token>`. Customer-only routes also verify that the authenticated account has `user_type=customer` and an existing customer row. Public catalog routes do not require a token.

All request and response bodies use JSON. Paginated routes return Laravel pagination fields (`data`, `links`, and `meta`). IDs below are database primary keys unless stated otherwise.

## Authentication and profile

| Method | Path | Auth | Purpose |
|---|---|---:|---|
| POST | `/register` | No | Create customer account and customer row, issue a bearer token, and send a six-digit email OTP valid for 10 minutes. Response `data.otp_sent` reports delivery status. Body: `name`, `email`, `phone?`, `password`, `password_confirmation`. |
| POST | `/register/verify-otp` | Yes | Verify the registration email. Body: `code` (six digits). Sets `email_verified_at` and clears the temporary OTP. Limited to 10 attempts per minute. |
| POST | `/register/resend-otp` | Yes | Generate and email a new six-digit code with a fresh 10-minute expiry. Limited to 3 requests per minute. |
| POST | `/login` | No | Login with `identifier` (email or phone) and `password`; returns a bearer token. |
| GET | `/me` | Yes | Read customer profile. |
| PATCH | `/me` | Yes | Update `name`, `email`, `phone`, and/or `current_location`. Email must remain unique. |
| PUT | `/me/password` | Yes | Change password. Body: `current_password`, `password`, `password_confirmation`. |
| POST | `/logout` | Yes | Revoke the current token. |

## Customer cars and catalog

| Method | Path | Auth | Purpose / parameters |
|---|---|---:|---|
| GET | `/manufacturers` | No | List manufacturers. |
| GET | `/models` | No | List car models; optional `manufacturer_id`. |
| GET | `/my-cars` | Yes | List the authenticated customer's registered models. |
| POST | `/my-cars` | Yes | Register a model. Body: `model_id`. |
| GET | `/my-cars/current` | Yes | Read the current vehicle selection (`data.model_id`, `data.model`, or `null`). |
| PUT | `/my-cars/current` | Yes | Select or clear the current vehicle. Body: `model_id` (catalog model ID or `null`). Selecting a model also registers it in the customer's saved models. |
| DELETE | `/my-cars/{model}` | Yes | Remove a registered model. |
| GET | `/vehicles` | Yes | Combined model catalog with approved, available dealer cars, saved models, and `current_vehicle`. Model rows include manufacturer, battery capacity (`kWh`), connector type, and available car dealer references. |
| GET | `/vehicles/current` | Yes | Read the current model selection. |
| PUT | `/vehicles/current` | Yes | Set or clear the current model using nullable `model_id`. A selected model is added to the saved-model list. |
| GET | `/cars` | No | Available approved cars. Optional `q`, `manufacturer_id`, `dealer_id`, `showroom_id`, `year`, `charger_type`, `min_price`, `max_price`, `sort` (`price_asc`, `price_desc`, `newest`), `per_page`. |
| GET | `/cars/{car}` | No | Approved car details, model, manufacturer, dealer, and dealer showrooms. |
| GET | `/showrooms` | No | Approved showrooms. Optional `q`, `location`, `per_page`. |

## Vehicle catalog

The current customer API supports browsing approved cars, showrooms, and registered vehicles. It does not expose purchase, checkout, or transaction endpoints.

## Stations and suggested charging locations

| Method | Path | Auth | Purpose / parameters |
|---|---|---:|---|
| GET | `/stations` | No | Approved stations and chargers. Optional `q`, `location`, `city`, `charger_type`, `charger_status`, `station_status`, `available`, `per_page`. `city` searches the stored address because there is no city column. |
| GET | `/stations/{station}` | No | Station, charger, location, schedule, and station-owner details. |
| GET | `/stations/recommendations` | Yes | Compatible active stations for a registered car. Optional `model_id` (required when multiple models are registered), `latitude`, `longitude`, `limit`. Uses profile coordinates only when `current_location` contains a numeric coordinate pair. Orders by geographic distance when coordinates are available. |

The `chargers` table has no charging-price column; responses explicitly mark charger price as unavailable rather than inventing a tariff.

## Service directory

| Method | Path | Auth | Purpose / parameters |
|---|---|---:|---|
| GET | `/facilities` | No | Approved facilities with provider details. Optional `q`, `location`, `category` (`workshop`, `spare_parts`), `service_type`, `per_page`. |
| GET | `/facilities/{facility}` | No | Approved facility and provider details. |
| GET | `/service-providers` | No | Active, approved providers and their approved facilities. Same search/filter parameters as `/facilities`. |
| GET | `/service-providers/{provider}` | No | Provider and approved facilities. |

Filtering by workshop or spare-parts category relies on the provider's stored `service_type`; the database has no separate facility category column.

## Favorites

| Method | Path | Auth | Purpose / parameters |
|---|---|---:|---|
| GET | `/favorites` | Yes | Paginated list of customer favorites. Each record preserves `favorite_id`, `favorite_type`, `car_id`/`station_id`, and includes compatibility aliases `id`, `favoritable_type`, `favoritable_id`, and resolved `item`, as well as loaded `car`/`station` details. |
| POST | `/favorites` | Yes | Add a target. Body: `target_type` (`car` or `station`), `target_id`. Existing favorites are returned without duplication. |
| DELETE | `/favorites/{favorite}` | Yes | Remove an owned favorite by `favorite_id`. |

The `favorites` table only has `car_id` and `station_id` target columns; facility/provider favorites are not representable.

## Ratings

| Method | Path | Auth | Purpose / parameters |
|---|---|---:|---|
| GET | `/ratings` | Yes | Without target filters, list the customer's ratings. With `target_type` and `target_id`, list ratings and summary for that target. Supported types: `car`, `station`, `service_provider`, `platform`. Platform does not take a `target_id`. |
| POST | `/ratings` | Yes | Create or upsert the customer's rating. Body: `target_type`, `number_of_stars` (1–5), `comment`; non-platform types also require `target_id`. |
| PUT | `/ratings/{rating}` | Yes | Update stars/comment on an owned rating. Body: `number_of_stars`, `comment`. |

The database supports direct ratings for cars, stations, service providers, and platform ratings (with all three target IDs null). It has no direct target key for an individual dealer or facility; a car rating is not treated as a dealer rating.

## Chat

| Method | Path | Auth | Purpose / parameters |
|---|---|---:|---|
| GET | `/chat-rooms` | Yes | List this customer's rooms with dealer and latest-message details. Optional `q`, `per_page`. |
| POST | `/chat-rooms` | Yes | Open or restore the customer's room with an approved dealer. Body: `dealer_id`, optional `first_message`. One room is reused per customer/dealer pair. |
| GET | `/chat-rooms/{room}/messages` | Yes | Paginated messages for an owned room, in chronological order. |
| POST | `/chat-rooms/{room}/messages` | Yes | Send a message. Body: `content`. |

`chat_rooms.dealer_id` is the only participant foreign key in the schema, so these APIs can chat with car dealers only. `conversations` has no sender column; this API uses `status=sent_by_customer` for customer messages and reserves `sent_by_dealer` for the dealer-side integration. The schema also has no message-read state or car context on a room.

## Notifications

| Method | Path | Auth | Purpose |
|---|---|---:|---|
| GET | `/notifications` | Yes | List notifications assigned to this user; response includes `unread_count`. Optional `notification_type`, `per_page`. |
| GET | `/notifications/unread-count` | Yes | Return the unread count. |
| POST | `/notifications/{notification}/read` | Yes | Acknowledge one assigned notification as read. |
| POST | `/notifications/read-all` | Yes | Acknowledge all assigned notifications as read. |

`user_notifications` has no `is_read` column. For these read actions, the user's pivot assignment is detached; the shared notification row and other users' assignments remain, while the acknowledged item disappears from this user's inbox. Assigned notifications are counted as unread.

## Coverage review and schema limitations

The API now covers the persistent customer flows in the analysis and customer screens: account/profile, registered cars, car browsing and checkout, station browsing/recommendation, service directory, car/station favorites, supported ratings, dealer chat, and notification inbox.

The following screen behavior remains local, simulated, or cannot be represented by the current schema; no migration or non-customer route was added to fake persistence for it:

- Customer signup uses a randomly generated six-digit email OTP stored with a 10-minute expiry. Successful verification fills the existing `email_verified_at` column and clears the temporary code. Login is blocked while a new account has an unverified OTP. Older customer accounts without a pending OTP remain accessible.
- Notification/offer preferences and language are stored in local preferences; the database has no customer preference columns.
- The support/privacy page is static UI. The assistant prompts and turn-by-turn trip screen are demonstrations; station recommendations return compatible stations and distance, not road geometry or live travel time.
- The Flutter password screen currently asks only for the new password and confirmation; the protected password API also requires `current_password`.
- Chat with service providers or station owners, chat unread state, individual facility/dealer ratings, and facility/provider favorites require schema support that is absent today.
- Rating replies shown by the local UI have no reply field in `ratings`.

## Smoke test against `ev_yemen`

The core flow completed against the configured database: customer registration (201), login/token (200), profile (200), car catalog (200), station catalog (200), and adding a favorite (201). Since the imported catalog had no approved car/station fixtures, the car, dealer, model, and station used for list/favorite checks were created inside a database transaction. The transaction was rolled back, and a post-rollback query confirmed that the test customer and fixtures were absent. The customer email OTP migration adds only `otp_code` and indexed `otp_expires_at`; the existing `email_verified_at` column is retained. The database already contained application tables while its migration history was empty, so a full `php artisan migrate` stops at the pre-existing `users` table; the OTP migration was applied directly by path without altering existing data.

The existing generic `/api/user` route is outside this customer namespace and is not part of this customer route inventory.

## Email delivery configuration

For actual email delivery, set the SMTP provider's values in `.env` (the current local mailer is `log`, which does not deliver messages):

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.your-provider.example
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=verified-sender@example.com
MAIL_FROM_NAME="EV Yemen"
```

Run `php artisan config:clear` if configuration is cached. Registration remains successful when delivery is unavailable, returns `data.otp_sent=false`, and the OTP screen offers a retry after email delivery is configured.
