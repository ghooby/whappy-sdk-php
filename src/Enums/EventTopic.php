<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Topic granular do evento de webhook (campo `topic`, ex.: `contact:new/text`).
 *
 * Espelha `App\Enums\EventTopic` do whappy-backend — é o catálogo que o
 * webhook assina no cadastro (`events`, que também aceita curingas como
 * `group:*` e `group:new/*`). O valor cru fica em `Event::$topicString`;
 * topics novos que o SDK ainda não conhece viram `null` em `Event::$topic`,
 * sem quebrar.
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

    // Diagnóstico do canal em tempo real da organização.
    case WebsocketPong = 'websocket:pong';

    // =========================
    // BLOCKLIST
    // =========================
    case BlocklistChanged = 'blocklist:changed';

    // =========================
    // CHAT STATE
    // =========================
    case ChatStateRead    = 'chat:state/read';
    case ChatStateCleared = 'chat:state/cleared';
    case ChatStateDeleted = 'chat:state/deleted';

    // =========================
    // CHAT CHANGED
    // =========================
    case ChatChangedPresence = 'chat:changed/presence';
    case ChatChangedMute     = 'chat:changed/mute';
    case ChatChangedPin      = 'chat:changed/pin';
    case ChatChangedArchive  = 'chat:changed/archive';

    // =========================
    // CHAT MESSAGE (ação local da conta numa mensagem: favoritar e apagar
    // só pra mim — não é a exclusão pra todos, que vai por <escopo>:message/deleted)
    // =========================
    case ChatMessageStarred = 'chat:message/starred';
    case ChatMessageDeleted = 'chat:message/deleted';

    // =========================
    // COMMUNITY
    // =========================
    case CommunityChangedPhoto       = 'community:changed/photo';
    case CommunityChangedName        = 'community:changed/name';
    case CommunityChangedDescription = 'community:changed/description';
    case CommunityChangedLocked      = 'community:changed/locked';
    case CommunityChangedAnnounce    = 'community:changed/announce';
    case CommunityChangedApproval    = 'community:changed/approval';
    case CommunityChangedExpiration  = 'community:changed/expiration';
    case CommunityChangedInviteLink  = 'community:changed/invite_link';
    case CommunityChangedSuspended   = 'community:changed/suspended';

    case CommunityJoined  = 'community:joined';
    case CommunityLeft    = 'community:left';
    case CommunityDeleted = 'community:deleted';

    case CommunityGroupLinked   = 'community:group/linked';
    case CommunityGroupUnlinked = 'community:group/unlinked';

    case CommunityParticipantsPromoted = 'community:participants/promoted';
    case CommunityParticipantsDemoted  = 'community:participants/demoted';
    case CommunityParticipantsJoined   = 'community:participants/joined';
    case CommunityParticipantsLeft     = 'community:participants/left';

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
    case CommunityNewQuiz     = 'community:new/quiz';
    case CommunityNewEvent    = 'community:new/event';
    case CommunityNewInvite   = 'community:new/invite';
    case CommunityNewUnknown  = 'community:new/unknown';
    case CommunityNewPix      = 'community:new/pix';
    case CommunityNewProduct  = 'community:new/product';
    case CommunityNewFailed   = 'community:new/failed';

    // =========================
    // GROUP CHANGED
    // =========================
    case GroupChangedPhoto       = 'group:changed/photo';
    case GroupChangedName        = 'group:changed/name';
    case GroupChangedDescription = 'group:changed/description';
    case GroupChangedLocked      = 'group:changed/locked';
    case GroupChangedAnnounce    = 'group:changed/announce';
    case GroupChangedRestricted  = 'group:changed/restricted';
    case GroupChangedApproval    = 'group:changed/approval';
    case GroupChangedExpiration  = 'group:changed/expiration';
    case GroupChangedInviteLink  = 'group:changed/invite_link';
    case GroupChangedSuspended   = 'group:changed/suspended';

    // A própria instância entrou, saiu ou o grupo deixou de existir.
    case GroupJoined  = 'group:joined';
    case GroupLeft    = 'group:left';
    case GroupDeleted = 'group:deleted';

    // =========================
    // GROUP PARTICIPANTS
    // =========================
    case GroupParticipantsPromoted = 'group:participants/promoted';
    case GroupParticipantsDemoted  = 'group:participants/demoted';
    case GroupParticipantsJoined   = 'group:participants/joined';
    case GroupParticipantsLeft     = 'group:participants/left';

    // =========================
    // GROUP NEW MESSAGES
    // =========================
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
    case GroupNewQuiz        = 'group:new/quiz';
    case GroupNewEvent       = 'group:new/event';
    case GroupNewInvite      = 'group:new/invite';
    case GroupNewUnknown     = 'group:new/unknown';
    case GroupNewPix         = 'group:new/pix';
    case GroupNewProduct     = 'group:new/product';
    case GroupNewUnavailable = 'group:new/unavailable';
    case GroupNewFailed      = 'group:new/failed';

    // =========================
    // GROUP MESSAGE STATUS (recibo sobre mensagem de terceiro no grupo — a
    // nossa própria vai por WhappyMessage*)
    // =========================
    case GroupMessageDelivered = 'group:message/delivered';
    case GroupMessageRead      = 'group:message/read';
    case GroupMessagePlayed    = 'group:message/played';
    case GroupMessageEdited    = 'group:message/edited';
    case GroupMessageDeleted   = 'group:message/deleted';

    // =========================
    // SESSION
    // =========================
    case SessionUnpaired     = 'session:unpaired';
    case SessionConnected    = 'session:connected';
    case SessionDisconnected = 'session:disconnected';
    case SessionError        = 'session:error';
    case SessionBanned       = 'session:banned';
    // Janela de graça: a conexão caiu e ainda pode voltar sozinha (unstable),
    // ou voltou dentro dela (stable).
    case SessionUnstable = 'session:unstable';
    case SessionStable   = 'session:stable';

    // Sincronização do histórico depois de conectar.
    case SessionSyncStarted  = 'session:sync/started';
    case SessionSyncReady    = 'session:sync/ready';
    case SessionSyncFinished = 'session:sync/finished';
    case SessionSyncFailed   = 'session:sync/failed';

    // =========================
    // PAIRING
    // =========================
    case PairingStarted = 'pairing:started';
    case PairingQr      = 'pairing:qr';
    case PairingSuccess = 'pairing:success';
    case PairingFailed  = 'pairing:failed';

    // =========================
    // WHAPPY MESSAGE (ciclo de vida de mensagem NOSSA — só faz sentido pro
    // que essa instância mandou; recibo/edição/remoção de mensagem de
    // terceiro vai pelo topic escopado do chat: contact/group/newsletter/
    // status:message/*)
    // =========================
    // Terminou o que estava esperando (hoje: processamento de mídia) e já
    // pode ser enviada. Separado de `queued` porque ficar pronta e entrar na
    // fila são dois momentos distintos.
    case WhappyMessageReady  = 'whappy:message/ready';
    case WhappyMessageQueued = 'whappy:message/queued';
    // Saiu da fila e começou a ser enviada. Não é status — fecha o tempo
    // de espera na fila e abre o de envio.
    case WhappyMessageSending   = 'whappy:message/sending';
    case WhappyMessageSent      = 'whappy:message/sent';
    case WhappyMessageDelivered = 'whappy:message/delivered';
    case WhappyMessageRead      = 'whappy:message/read';
    case WhappyMessagePlayed    = 'whappy:message/played';
    case WhappyMessageFailed    = 'whappy:message/failed';
    case WhappyMessageEdited    = 'whappy:message/edited';
    case WhappyMessageDeleted   = 'whappy:message/deleted';

    // =========================
    // WHAPPY STATUS (status que ESTA instância postou pela API).
    // Separado de whappy:message/* porque status não é mensagem; status de
    // contato continua em status:*.
    // =========================
    case WhappyStatusPosted    = 'whappy:status/posted';
    case WhappyStatusDeleted   = 'whappy:status/deleted';
    case WhappyStatusDelivered = 'whappy:status/delivered';
    case WhappyStatusRead      = 'whappy:status/read';
    case WhappyStatusPlayed    = 'whappy:status/played';

    // =========================
    // WHAPPY MEDIA (arquivos e processamento — nossos também, e pelo mesmo
    // motivo que os de mensagem moram em `whappy:`: não vêm do WhatsApp, são
    // o ciclo de vida do que a plataforma guarda e converte)
    // =========================
    case WhappyFileCreated   = 'whappy:file/created';
    case WhappyFileCompleted = 'whappy:file/completed';
    case WhappyFileDeleted   = 'whappy:file/deleted';

    // Um topic por estado, e não um `whappy:process/updated` genérico, pela
    // mesma razão de `whappy:message/*`: quem integra quase sempre quer UM
    // estado (o `failed`, pra avisar alguém; o `finished`, pra seguir o
    // fluxo), e um topic só obrigaria a assinar os cinco e filtrar fora.
    case WhappyProcessCreated  = 'whappy:process/created';
    case WhappyProcessQueued   = 'whappy:process/queued';
    case WhappyProcessStarted  = 'whappy:process/started';
    case WhappyProcessFinished = 'whappy:process/finished';
    case WhappyProcessFailed   = 'whappy:process/failed';

    // =========================
    // MEDIA DOWNLOAD (mídia recebida do WhatsApp baixada — sob demanda via
    // POST /v1/media/download, ou automático conforme preferences.download)
    // =========================
    case MediaDownloadCompleted = 'media:download/completed';
    case MediaDownloadFailed    = 'media:download/failed';

    // =========================
    // NEWSLETTER
    // =========================
    case NewsletterChangedPhoto = 'newsletter:changed/photo';
    case NewsletterChangedMute  = 'newsletter:changed/mute';

    case NewsletterJoined = 'newsletter:joined';
    case NewsletterLeft   = 'newsletter:left';

    case NewsletterNewText        = 'newsletter:new/text';
    case NewsletterNewImage       = 'newsletter:new/image';
    case NewsletterNewVideo       = 'newsletter:new/video';
    case NewsletterNewAudio       = 'newsletter:new/audio';
    case NewsletterNewSticker     = 'newsletter:new/sticker';
    case NewsletterNewReaction    = 'newsletter:new/reaction';
    case NewsletterNewPoll        = 'newsletter:new/poll';
    case NewsletterNewQuiz        = 'newsletter:new/quiz';
    case NewsletterNewQuestion    = 'newsletter:new/question';
    case NewsletterNewUnknown     = 'newsletter:new/unknown';
    case NewsletterNewUnavailable = 'newsletter:new/unavailable';
    case NewsletterNewFailed      = 'newsletter:new/failed';

    case NewsletterMessageDelivered = 'newsletter:message/delivered';
    case NewsletterMessageRead      = 'newsletter:message/read';
    case NewsletterMessagePlayed    = 'newsletter:message/played';
    case NewsletterMessageEdited    = 'newsletter:message/edited';
    case NewsletterMessageDeleted   = 'newsletter:message/deleted';

    // =========================
    // PRIVACY
    // =========================
    case PrivacyChangedLastSeen     = 'privacy:changed/last_seen';
    case PrivacyChangedStatus       = 'privacy:changed/status';
    case PrivacyChangedProfile      = 'privacy:changed/profile';
    case PrivacyChangedGroupAdd     = 'privacy:changed/group_add';
    case PrivacyChangedReadReceipts = 'privacy:changed/read_receipts';
    case PrivacyChangedCallAdd      = 'privacy:changed/call_add';
    case PrivacyChangedOnline       = 'privacy:changed/online';

    // =========================
    // CALL
    // =========================
    case CallReceived = 'call:received';
    case CallRejected = 'call:rejected';

    // =========================
    // STATUS
    // =========================
    case StatusNewText        = 'status:new/text';
    case StatusNewImage       = 'status:new/image';
    case StatusNewVideo       = 'status:new/video';
    case StatusNewVoice       = 'status:new/voice';
    case StatusNewUnknown     = 'status:new/unknown';
    case StatusNewUnavailable = 'status:new/unavailable';
    case StatusNewFailed      = 'status:new/failed';

    case StatusMessageDelivered = 'status:message/delivered';
    case StatusMessageRead      = 'status:message/read';
    case StatusMessagePlayed    = 'status:message/played';
    case StatusMessageEdited    = 'status:message/edited';
    case StatusMessageDeleted   = 'status:message/deleted';

    // =========================
    // CONTACT NEW MESSAGES
    // =========================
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
    case ContactNewQuiz        = 'contact:new/quiz';
    case ContactNewEvent       = 'contact:new/event';
    case ContactNewInvite      = 'contact:new/invite';
    case ContactNewUnknown     = 'contact:new/unknown';
    case ContactNewPix         = 'contact:new/pix';
    case ContactNewOrder       = 'contact:new/order';
    case ContactNewCharge      = 'contact:new/charge';
    case ContactNewProduct     = 'contact:new/product';
    case ContactNewUnavailable = 'contact:new/unavailable';
    case ContactNewFailed      = 'contact:new/failed';

    // =========================
    // CONTACT MESSAGE STATUS (recibo sobre mensagem de terceiro — a nossa
    // própria vai por WhappyMessage*)
    // =========================
    case ContactMessageDelivered = 'contact:message/delivered';
    case ContactMessageRead      = 'contact:message/read';
    case ContactMessagePlayed    = 'contact:message/played';
    case ContactMessageEdited    = 'contact:message/edited';
    case ContactMessageDeleted   = 'contact:message/deleted';

    // =========================
    // CONTACT CHANGED (perfil de um contato mudou)
    // =========================
    case ContactChangedName     = 'contact:changed/name';
    case ContactChangedPhoto    = 'contact:changed/photo';
    case ContactChangedAbout    = 'contact:changed/about';
    case ContactChangedPresence = 'contact:changed/presence';
    case ContactChangedIdentity = 'contact:changed/identity';
}
