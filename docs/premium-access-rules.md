# Vibely Premium Access Rules

This document is the source of truth for Vibely's Free vs Premium feature matrix, billing lifecycle, and phased rollout controls.

## Feature Matrix

| Area | Free | Premium | Enforcement |
| --- | --- | --- | --- |
| Daily card creation | `free_daily_card_limit` system setting (default `10`/day) | `premium_daily_card_limit` system setting (default `100`/day) | Server-side transaction lock in `CardController::store`; resets daily for both tiers |
| Song search, recent/trending, saved songs, card history | Included | Included | Never locked |
| AI Assistant (`generate`, `playlist-proposal`, `mood-genre-proposal`, `queue`) | Locked | Included | `premium:ai_assistant` middleware (`403` JSON `code: premium_required`) |
| AI Audio Stem Splitting (`POST /user/api/stems/split`) | Locked | Included | `premium:stem_splitting` middleware (`403` JSON `code: premium_required`) |
| AI Card Captions (`POST /user/card/ai-caption`) | Non-AI fallback caption only (no AI provider call, no quota consumed) | AI-generated caption (with fallback if provider unavailable) | Checked in `CardController::generateCaption`; returns `200` with `is_ai: false, premium_required: true` |
| Read-only AI/stem status & downloads | Existing items stay readable | Included | Never locked |
| Workspaces: create, view, switch, update settings, accept/decline invites, view/remove members, revoke Spotify | Included | Included | Existing members are never removed on lapse |
| Workspace collaboration: invite members & share Spotify connection | Locked unless **workspace owner** has active Premium | Included when workspace owner has active Premium | Checked via `EntitlementService::canUseWorkspaceCollaboration` in `WorkspaceController` (`403`) |
| Spotify Studio: connect, disconnect, refresh, browse, liked tracks, playlist details, album aliases, single-playlist CRUD (`create`, `update`, `add tracks`, `reorder`, `remove tracks`) | Included | Included | Never locked |
| Spotify Studio bulk tools: duplicate playlist, duplicate-track detection/removal, bulk queue (`POST /user/spotify/queue`) | Locked | Included | `premium:spotify_bulk` middleware (`403` JSON `code: premium_required`) |

## Billing, Cancellation, Grace Period & Revocation

- **Provider**: Stripe Checkout (`mode=subscription`, monthly interval) + Billing Portal + signed webhooks (`POST /webhooks/stripe`).
- **Checkout return**: Returning to `/user/upgrade?checkout=success` never activates Premium by itself. Only a verified Stripe webhook confirms payment and unlocks access.
- **Idempotency**: Every Stripe event ID is recorded in `webhook_events` (`provider`, `provider_event_id` unique). Duplicate events return `200` without re-applying side effects.
- **Cancellation**: Cancelling sets `cancel_at_period_end = true`. Paid access remains active until `current_period_end`.
- **Failed renewal (`invoice.payment_failed`)**: Subscription moves to `past_due` with a configurable grace period (`premium_grace_period_days`, default `3` days). Repeated failed retry webhooks never extend `grace_period_ends_at`. Once the grace period ends, access reverts to Free automatically.
- **Refund / Chargeback (`charge.refunded`, `charge.dispute.created`)**: Matching payment is marked `refunded`/`disputed` and the subscription is immediately revoked (`status = revoked`, `grace_period_ends_at = null`). User data is preserved.
- **Manual grants**: Admin-assigned Premium is stored separately in `premium_grants` so paid subscriptions and manual grants are clearly distinguished and tracked independently.

## Rollout Modes

Controlled by the `premium_rollout_mode` system setting (configured in **Admin → Plans & Billing**):

- `off` *(default)*: No Premium feature locks or Stripe Checkout are enforced. Preserves pre-launch behavior.
- `beta`: Locks and checkout apply only to signed-in users whose normalized email is listed in `premium_beta_emails`.
- `everyone`: Locks and checkout apply to all regular user accounts.

Admin accounts always retain access and are excluded from regular-user billing locks.
