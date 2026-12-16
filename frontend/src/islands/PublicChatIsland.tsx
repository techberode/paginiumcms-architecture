import React, { useEffect, useState } from 'react';
import { Loader2, Send } from 'lucide-react';
import {
  fetchPublicChatConfig,
  handoffPublicChat,
  sendPublicChatMessage,
  type PublicChatConfig,
} from '../api/publicChat';
import { useI18n } from '../context/I18nContext';
import { BTN_PRIMARY, INPUT_THEME, PUBLIC_CARD } from '../theme/publicUiClasses';
import type { IslandProps } from './publicIslandDefinitions';

const SESSION_KEY = 'pg-ai-chat-session';

function storedSession(): string {
  try {
    return window.sessionStorage.getItem(SESSION_KEY) || '';
  } catch {
    return '';
  }
}

function rememberSession(sessionId: string): void {
  if (sessionId === '') {
    return;
  }
  try {
    window.sessionStorage.setItem(SESSION_KEY, sessionId);
  } catch {
    // Private mode can reject storage. The server still issues a new id.
  }
}

export const PublicChatIsland: React.FC<{ attrs: IslandProps }> = ({ attrs }) => {
  const { t } = useI18n();
  const [config, setConfig] = useState<PublicChatConfig | null>(null);
  const [loading, setLoading] = useState(true);
  const [draft, setDraft] = useState('');
  const [honeypot, setHoneypot] = useState('');
  const [email, setEmail] = useState('');
  const [name, setName] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [lines, setLines] = useState<Array<{ role: 'visitor' | 'assistant'; text: string }>>([]);
  const [sessionId, setSessionId] = useState('');
  const [handedOff, setHandedOff] = useState(false);

  useEffect(() => {
    let cancelled = false;
    setSessionId(storedSession());
    void fetchPublicChatConfig().then((next) => {
      if (!cancelled) {
        setConfig(next);
        setLoading(false);
      }
    });
    return () => {
      cancelled = true;
    };
  }, []);

  if (loading) {
    return (
      <div className={`${PUBLIC_CARD} p-6 flex justify-center`}>
        <Loader2 className="h-6 w-6 animate-spin text-theme-text-muted" aria-hidden />
      </div>
    );
  }

  if (!config?.enabled) {
    return null;
  }

  const title = config.title || attrs.title || t('public.aiChat.title');
  const welcome = config.welcome || t('public.aiChat.welcome');
  const showEmail = config.leadCapture !== 'none';

  const onSend = async (event: React.FormEvent) => {
    event.preventDefault();
    const message = draft.trim();
    if (message === '' || busy) {
      return;
    }
    setBusy(true);
    setError('');
    setLines((current) => [...current, { role: 'visitor', text: message }]);
    setDraft('');
    const result = await sendPublicChatMessage(message, sessionId, honeypot);
    setBusy(false);
    if (!result.ok) {
      setError(result.error);
      return;
    }
    rememberSession(result.data.sessionId);
    setSessionId(result.data.sessionId);
    setLines((current) => [...current, { role: 'assistant', text: result.data.reply }]);
  };

  const onHandoff = async () => {
    const lastVisitor = [...lines].reverse().find((line) => line.role === 'visitor');
    if (!lastVisitor || busy) {
      return;
    }
    setBusy(true);
    setError('');
    const result = await handoffPublicChat({
      message: lastVisitor.text,
      sessionId,
      email,
      name,
      honeypot,
    });
    setBusy(false);
    if (!result.ok) {
      setError(result.error || t('public.aiChat.failed'));
      return;
    }
    setHandedOff(true);
  };

  return (
    <section className={`${PUBLIC_CARD} p-6 sm:p-8`} aria-labelledby="pg-ai-chat-title">
      <h2 id="pg-ai-chat-title" className="text-lg font-black text-theme-text mb-1">
        {title}
      </h2>
      <p className="text-sm text-theme-text-muted mb-4">{welcome}</p>
      <div className="space-y-3 mb-4" aria-live="polite">
        {lines.map((line, index) => (
          <p
            key={`${line.role}-${index}`}
            className={
              line.role === 'visitor'
                ? 'text-sm text-theme-text'
                : 'text-sm text-theme-text-muted'
            }
          >
            {line.text}
          </p>
        ))}
      </div>
      <form onSubmit={(event) => void onSend(event)} className="space-y-3">
        <label className="absolute -left-[9999px]" aria-hidden="true">
          Company
          <input value={honeypot} onChange={(event) => setHoneypot(event.target.value)} tabIndex={-1} autoComplete="off" />
        </label>
        <label className="block text-sm font-semibold text-theme-text">
          {t('public.aiChat.message')}
          <textarea
            className={`mt-1 w-full px-3 py-2 rounded-lg ${INPUT_THEME}`}
            rows={3}
            value={draft}
            maxLength={500}
            onChange={(event) => setDraft(event.target.value)}
          />
        </label>
        {error !== '' && <p className="text-sm text-red-600">{error}</p>}
        <button type="submit" className={`${BTN_PRIMARY} px-4 py-2 inline-flex items-center gap-2`} disabled={busy}>
          {busy ? <Loader2 className="h-4 w-4 animate-spin" aria-hidden /> : <Send className="h-4 w-4" aria-hidden />}
          {t('public.aiChat.send')}
        </button>
      </form>
      {config.handoff && lines.some((line) => line.role === 'visitor') && (
        <div className="mt-4 space-y-3 border-t border-theme-border/60 pt-4">
          {handedOff ? (
            <p className="text-sm font-semibold text-emerald-700 dark:text-emerald-300">{t('public.aiChat.handedOff')}</p>
          ) : (
            <>
              <label className="block text-sm font-semibold text-theme-text">
                {t('public.aiChat.name')}
                <input
                  className={`mt-1 w-full px-3 py-2 rounded-lg ${INPUT_THEME}`}
                  value={name}
                  maxLength={80}
                  onChange={(event) => setName(event.target.value)}
                />
              </label>
              {showEmail && (
                <label className="block text-sm font-semibold text-theme-text">
                  {t('public.aiChat.email')}
                  <input
                    type="email"
                    className={`mt-1 w-full px-3 py-2 rounded-lg ${INPUT_THEME}`}
                    value={email}
                    maxLength={120}
                    required={config.leadCapture === 'required_email'}
                    onChange={(event) => setEmail(event.target.value)}
                  />
                </label>
              )}
              <button type="button" className={`${BTN_PRIMARY} px-4 py-2`} disabled={busy} onClick={() => void onHandoff()}>
                {t('public.aiChat.handoff')}
              </button>
            </>
          )}
        </div>
      )}
    </section>
  );
};
