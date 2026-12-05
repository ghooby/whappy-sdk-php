<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Categoria grossa do evento de webhook (campo `type`, ex.: `message.received`).
 *
 * Espelha `App\Enums\EventType` do whappy-backend. Use `EventType::tryFrom()`:
 * o {@see \Whappy\Webhooks\Event} preserva o valor cru em `typeString`, então
 * um tipo novo da plataforma não quebra o SDK.
 */
enum EventType: string
{
    case InviteCreated  = 'invite.created';
    case InviteAccepted = 'invite.accepted';

    case MemberJoined  = 'member.joined';
    case MemberRemoved = 'member.removed';

    case OrganizationCreated = 'organization.created';
    case OrganizationUpdated = 'organization.updated';

    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleDeleted = 'role.deleted';

    case ApiKeyCreated = 'api_key.created';
    case ApiKeyDeleted = 'api_key.deleted';

    case WebhookCreated = 'webhook.created';
    case WebhookUpdated = 'webhook.updated';
    case WebhookDeleted = 'webhook.deleted';

    case WebsocketPong = 'websocket.pong';

    case MessageReceived   = 'message.received';
    case MessageStatus     = 'message.status';
    case MessageReaction   = 'message.reaction';
    case ChatUpdated       = 'chat.updated';
    case GroupUpdated      = 'group.updated';
    case ContactUpdated    = 'contact.updated';
    case CommunityUpdated  = 'community.updated';
    case NewsletterUpdated = 'newsletter.updated';
    case SessionUpdated    = 'session.updated';
    case PairingUpdated    = 'pairing.updated';
    case FileUpdated       = 'file.updated';
    case ProcessingUpdated = 'processing.updated';
    case MediaUpdated      = 'media.updated';
    case PrivacyUpdated    = 'privacy.updated';
    case BlocklistUpdated  = 'blocklist.updated';
    case CallUpdated       = 'call.updated';
    case StatusUpdated     = 'status.updated';
}
