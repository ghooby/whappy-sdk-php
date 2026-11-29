<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Topic granular do evento de webhook (campo `topic`, ex.: `contact:new/text`).
 *
 * Espelha o catálogo de topics da plataforma — é o que o webhook assina no
 * cadastro. O valor cru fica em `Event::$topicString`; tópicos novos que o
 * SDK ainda não conhece viram `null` em `Event::$topic`, sem quebrar.
 */
enum EventTopic: string
{
    case InviteCreated  = 'invite:created';
    case InviteAccepted = 'invite:accepted';

    case MemberJoined  = 'member:joined';
    case MemberRemoved = 'member:removed';

    case OrganizationCreated = 'organization:created';
    case OrganizationUpdated = 'organization:updated';

    case RoleCreated = 'role:created';
    case RoleUpdated = 'role:updated';
    case RoleDeleted = 'role:deleted';

    case ApiKeyCreated = 'api_key:created';
    case ApiKeyDeleted = 'api_key:deleted';

    case WebhookCreated = 'webhook:created';
    case WebhookUpdated = 'webhook:updated';
    case WebhookDeleted = 'webhook:deleted';

    case WebsocketPong = 'websocket:pong';

    case BlocklistChanged = 'blocklist:changed';

    case ChatStateRead    = 'chat:state/read';
    case ChatStateCleared = 'chat:state/cleared';
    case ChatStateDeleted = 'chat:state/deleted';

    case ChatChangedPresence = 'chat:changed/presence';
    case ChatChangedMute     = 'chat:changed/mute';
    case ChatChangedPin      = 'chat:changed/pin';
    case ChatChangedArchive  = 'chat:changed/archive';

    case CommunityChangedPhoto = 'community:changed/photo';

    case CommunityNewText     = 'community:new/text';
    case CommunityNewImage    = 'community:new/image';
    case CommunityNewVideo    = 'community:new/video';
    case CommunityNewAudio    = 'community:new/audio';
    case CommunityNewVoice    = 'community:new/voice';
    case CommunityNewDocument = 'community:new/document';
    case CommunityNewSticker  = 'community:new/sticker';
    case CommunityNewLocation = 'community:new/location';
    case CommunityNewContact  = 'community:new/contact';
    case CommunityNewReaction = 'community:new/reaction';
    case CommunityNewPoll     = 'community:new/poll';
    case CommunityNewEvent    = 'community:new/event';
    case CommunityNewInvite   = 'community:new/invite';
    case CommunityNewUnknown  = 'community:new/unknown';
    case CommunityNewPix      = 'community:new/pix';
    case CommunityNewOrder    = 'community:new/order';
    case CommunityNewProduct  = 'community:new/product';
    case CommunityNewFailed   = 'community:new/failed';

    case GroupChangedPhoto       = 'group:changed/photo';
    case GroupChangedName        = 'group:changed/name';
    case GroupChangedDescription = 'group:changed/description';
    case GroupChangedLocked      = 'group:changed/locked';
    case GroupChangedAnnounce    = 'group:changed/announce';
    case GroupChangedRestricted  = 'group:changed/restricted';
    case GroupChangedApproval    = 'group:changed/approval';
    case GroupChangedExpiration  = 'group:changed/expiration';

    case GroupParticipantsPromoted = 'group:participants/promoted';
    case GroupParticipantsDemoted  = 'group:participants/demoted';
    case GroupParticipantsJoined   = 'group:participants/joined';
    case GroupParticipantsLeft     = 'group:participants/left';

    case GroupNewText        = 'group:new/text';
    case GroupNewImage       = 'group:new/image';
    case GroupNewVideo       = 'group:new/video';
    case GroupNewAudio       = 'group:new/audio';
    case GroupNewVoice       = 'group:new/voice';
    case GroupNewDocument    = 'group:new/document';
    case GroupNewSticker     = 'group:new/sticker';
    case GroupNewLocation    = 'group:new/location';
    case GroupNewContact     = 'group:new/contact';
    case GroupNewReaction    = 'group:new/reaction';
    case GroupNewPoll        = 'group:new/poll';
    case GroupNewEvent       = 'group:new/event';
    case GroupNewInvite      = 'group:new/invite';
    case GroupNewUnknown     = 'group:new/unknown';
    case GroupNewPix         = 'group:new/pix';
    case GroupNewOrder       = 'group:new/order';
    case GroupNewProduct     = 'group:new/product';
    case GroupNewUnavailable = 'group:new/unavailable';
    case GroupNewFailed      = 'group:new/failed';

    case GroupMessageDelivered = 'group:message/delivered';
    case GroupMessageRead      = 'group:message/read';
    case GroupMessagePlayed    = 'group:message/played';
    case GroupMessageEdited    = 'group:message/edited';
    case GroupMessageDeleted   = 'group:message/deleted';

    case SessionUnpaired     = 'session:unpaired';
    case SessionConnected    = 'session:connected';
    case SessionDisconnected = 'session:disconnected';
    case SessionError        = 'session:error';
    case SessionBanned       = 'session:banned';

    case PairingStarted = 'pairing:started';
    case PairingQr      = 'pairing:qr';
    case PairingSuccess = 'pairing:success';
    case PairingFailed  = 'pairing:failed';

    case WhappyMessageReady     = 'whappy:message/ready';
    case WhappyMessageQueued    = 'whappy:message/queued';
    case WhappyMessageSending   = 'whappy:message/sending';
    case WhappyMessageSent      = 'whappy:message/sent';
    case WhappyMessageDelivered = 'whappy:message/delivered';
    case WhappyMessageRead      = 'whappy:message/read';
    case WhappyMessagePlayed    = 'whappy:message/played';
    case WhappyMessageFailed    = 'whappy:message/failed';
    case WhappyMessageEdited    = 'whappy:message/edited';
    case WhappyMessageDeleted   = 'whappy:message/deleted';

    case WhappyFileCreated   = 'whappy:file/created';
    case WhappyFileCompleted = 'whappy:file/completed';
    case WhappyFileDeleted   = 'whappy:file/deleted';

    case WhappyProcessCreated  = 'whappy:process/created';
    case WhappyProcessQueued   = 'whappy:process/queued';
    case WhappyProcessStarted  = 'whappy:process/started';
    case WhappyProcessFinished = 'whappy:process/finished';
    case WhappyProcessFailed   = 'whappy:process/failed';

    case MediaDownloadCompleted = 'media:download/completed';
    case MediaDownloadFailed    = 'media:download/failed';

    case NewsletterChangedPhoto = 'newsletter:changed/photo';

    case NewsletterNewText        = 'newsletter:new/text';
    case NewsletterNewImage       = 'newsletter:new/image';
    case NewsletterNewVideo       = 'newsletter:new/video';
    case NewsletterNewAudio       = 'newsletter:new/audio';
    case NewsletterNewVoice       = 'newsletter:new/voice';
    case NewsletterNewDocument    = 'newsletter:new/document';
    case NewsletterNewSticker     = 'newsletter:new/sticker';
    case NewsletterNewLocation    = 'newsletter:new/location';
    case NewsletterNewContact     = 'newsletter:new/contact';
    case NewsletterNewReaction    = 'newsletter:new/reaction';
    case NewsletterNewPoll        = 'newsletter:new/poll';
    case NewsletterNewEvent       = 'newsletter:new/event';
    case NewsletterNewInvite      = 'newsletter:new/invite';
    case NewsletterNewUnknown     = 'newsletter:new/unknown';
    case NewsletterNewPix         = 'newsletter:new/pix';
    case NewsletterNewOrder       = 'newsletter:new/order';
    case NewsletterNewProduct     = 'newsletter:new/product';
    case NewsletterNewUnavailable = 'newsletter:new/unavailable';
    case NewsletterNewFailed      = 'newsletter:new/failed';

    case NewsletterMessageDelivered = 'newsletter:message/delivered';
    case NewsletterMessageRead      = 'newsletter:message/read';
    case NewsletterMessagePlayed    = 'newsletter:message/played';
    case NewsletterMessageEdited    = 'newsletter:message/edited';
    case NewsletterMessageDeleted   = 'newsletter:message/deleted';

    case PrivacyChangedLastSeen     = 'privacy:changed/last_seen';
    case PrivacyChangedStatus       = 'privacy:changed/status';
    case PrivacyChangedProfile      = 'privacy:changed/profile';
    case PrivacyChangedGroupAdd     = 'privacy:changed/group_add';
    case PrivacyChangedReadReceipts = 'privacy:changed/read_receipts';
    case PrivacyChangedCallAdd      = 'privacy:changed/call_add';
    case PrivacyChangedOnline       = 'privacy:changed/online';

    case StatusNewText  = 'status:new/text';
    case StatusNewImage = 'status:new/image';
    case StatusNewVideo = 'status:new/video';
    case StatusNewVoice = 'status:new/voice';

    case StatusMessageDelivered = 'status:message/delivered';
    case StatusMessageRead      = 'status:message/read';
    case StatusMessagePlayed    = 'status:message/played';
    case StatusMessageDeleted   = 'status:message/deleted';

    case UserChangedStatus   = 'user:changed/status';
    case UserChangedPhoto    = 'user:changed/photo';
    case UserChangedPresence = 'user:changed/presence';

    case UserNewText     = 'user:new/text';
    case UserNewImage    = 'user:new/image';
    case UserNewVideo    = 'user:new/video';
    case UserNewAudio    = 'user:new/audio';
    case UserNewVoice    = 'user:new/voice';
    case UserNewDocument = 'user:new/document';

    case ContactNewText        = 'contact:new/text';
    case ContactNewImage       = 'contact:new/image';
    case ContactNewVideo       = 'contact:new/video';
    case ContactNewAudio       = 'contact:new/audio';
    case ContactNewVoice       = 'contact:new/voice';
    case ContactNewDocument    = 'contact:new/document';
    case ContactNewSticker     = 'contact:new/sticker';
    case ContactNewLocation    = 'contact:new/location';
    case ContactNewContact     = 'contact:new/contact';
    case ContactNewReaction    = 'contact:new/reaction';
    case ContactNewPoll        = 'contact:new/poll';
    case ContactNewEvent       = 'contact:new/event';
    case ContactNewInvite      = 'contact:new/invite';
    case ContactNewUnknown     = 'contact:new/unknown';
    case ContactNewPix         = 'contact:new/pix';
    case ContactNewOrder       = 'contact:new/order';
    case ContactNewProduct     = 'contact:new/product';
    case ContactNewUnavailable = 'contact:new/unavailable';
    case ContactNewFailed      = 'contact:new/failed';

    case ContactMessageDelivered = 'contact:message/delivered';
    case ContactMessageRead      = 'contact:message/read';
    case ContactMessagePlayed    = 'contact:message/played';
    case ContactMessageEdited    = 'contact:message/edited';
    case ContactMessageDeleted   = 'contact:message/deleted';
}
