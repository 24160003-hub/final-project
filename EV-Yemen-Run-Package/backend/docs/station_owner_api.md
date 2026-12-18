# Station Owner API

Base path: `/api/station-owner/v1`. Send `Accept: application/json`. Protected requests use a Sanctum bearer token. Registration and login are public.

## Authentication and onboarding

| Method | Path | Purpose |
|---|---|---|
| POST | `/auth/register` | Multipart owner registration. Requires `name`, `phone`, `password` and confirmation, facility fields, `latitude`, `longitude`, `opening_time`, `closing_time`, `facility_image`, and `documents[identity]`, `documents[commercial_register]`, `documents[activity_license]`, `documents[premises_proof]`. Creates the owner application and its first pending station in one transaction. Returns the token, owner, station, and application status. |
| POST | `/auth/login` | JSON `{identifier,password}`; identifier is phone or email. Returns token, owner, first station when present, and application status. |
| POST | `/auth/logout` | Revokes the current token. |
| GET | `/application-status` | Returns status, review fields, facility, and document URLs. |
| POST | `/documents` | Multipart resubmission for a rejected application; accepts one or more supported `documents[...]` files and returns the application to pending review. |

Registration files accept PDF, PNG, JPG, or JPEG, up to 5 MB each. Files are stored on Laravel's `public` disk under `station-owners/`.

## Profile and dashboard

| Method | Path | Purpose |
|---|---|---|
| GET | `/profile` | Owner identity, facility fields, application status, and owner documents. |
| PUT | `/profile` | Updates owner/facility fields; may include `facility_image`. |
| PUT | `/notification-preferences` | Updates `reviews`, `station`, `account`, and `language` preferences. |
| GET | `/dashboard` | Station summaries, charger and review counts, and average rating. |

## Stations, branches, chargers, and documents

`GET /stations` returns every station owned by the authenticated owner, including pending and approved stations. `POST /stations` creates an additional pending station and requires at least one `station_documents[...]` upload. `GET /stations/{station}`, `PUT /stations/{station}`, and `DELETE /stations/{station}` are owner-scoped. `PATCH /stations/{station}/status` accepts `station_status: open|closed`.

Station fields include `station_name`, `city`, `address`, `contact_number`, `latitude`, `longitude`, `opening_time`, `closing_time` (`HH:mm`), `station_status`, and optional `station_image`. The response includes chargers and station documents. Add/edit document uploads use `station_documents[document_type]`; files accept PDF, PNG, JPG, or JPEG, up to 10 MB each. `POST /stations/{station}/documents` appends document files to an owned station.

`GET|POST /branches` lists/creates owner branches. `PUT|DELETE /branches/{branch}` updates/deletes an owned branch.

`POST /stations/{station}/chargers` creates a charger. PUT and DELETE use `/stations/{station}/chargers/{chargerId}`; `PATCH` that path plus `/status` accepts `available|unavailable|occupied|maintenance`. `stations.charger_count` is synchronized after create/delete.

Station, branch, and charger mutations enforce owner scoping. Operations that add stations or chargers require an approved owner. Only approved stations appear in the public customer directory; station owner responses retain stations in every review state.

## Reviews and notifications

`GET /reviews?station_id=` lists ratings for the owner's stations and supports branch filtering. `POST /reviews/{rating}/reply` accepts `{owner_reply}`. `GET /notifications`, `PATCH /notifications/{id}/read`, and `PATCH /notifications/read-all` operate on the authenticated owner's notification assignments.
