import { apiClient } from './client';

export interface PublicChatConfig {
  enabled: boolean;
  title: string;
  welcome: string;
  handoff: boolean;
  leadCapture: 'none' | 'optional_email' | 'required_email';
}

export interface PublicChatReply {
  reply: string;
  sessionId: string;
  sources: Array<{ title: string; path: string }>;
  handoff: boolean;
}

export async function fetchPublicChatConfig(): Promise<PublicChatConfig | null> {
  const response = await apiClient.get<PublicChatConfig>('/api/public/ai-chat/config');
  return response.success && response.data ? response.data : null;
}

export async function sendPublicChatMessage(
  message: string,
  sessionId: string,
  honeypot: string
): Promise<{ ok: true; data: PublicChatReply } | { ok: false; error: string }> {
  const response = await apiClient.post<PublicChatReply>('/api/public/ai-chat/message', {
    message,
    sessionId,
    _hp: honeypot,
  });
  if (response.success && response.data) {
    return { ok: true, data: response.data };
  }

  return { ok: false, error: response.error || response.message || 'Chat failed' };
}

export async function handoffPublicChat(body: {
  message: string;
  sessionId: string;
  email: string;
  name: string;
  honeypot: string;
}): Promise<{ ok: boolean; error?: string }> {
  const response = await apiClient.post<{ id: string }>('/api/public/ai-chat/handoff', {
    message: body.message,
    sessionId: body.sessionId,
    email: body.email,
    name: body.name,
    _hp: body.honeypot,
  });
  if (response.success) {
    return { ok: true };
  }

  return { ok: false, error: response.error || response.message || 'Handoff failed' };
}
