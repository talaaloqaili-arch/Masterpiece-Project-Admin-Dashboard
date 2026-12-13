(() => {
  const widget = document.querySelector('[data-chatbot-widget]');
  if (!widget) return;

  const panel = widget.querySelector('[data-chatbot-panel]');
  const launcher = widget.querySelector('[data-chatbot-launcher]');
  const closeButton = widget.querySelector('[data-chatbot-close]');
  const newButton = widget.querySelector('[data-chatbot-new]');
  const messages = widget.querySelector('[data-chatbot-messages]');
  const status = widget.querySelector('[data-chatbot-status]');
  const form = widget.querySelector('[data-chatbot-form]');
  const input = widget.querySelector('[data-chatbot-input]');
  const sendButton = widget.querySelector('[data-chatbot-send]');
  const storageKey = widget.dataset.storageKey;
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const historyUrl = widget.dataset.historyUrl;
  const messageUrl = widget.dataset.messageUrl;

  let sending = false;
  let viewVersion = 0;
  let returnFocus = null;
  let activeConversationId = null;

  const readStoredConversationId = () => {
    try {
      return window.localStorage.getItem(storageKey);
    } catch (error) {
      setStatus('Conversation saving is unavailable in this browser.', true);
      return null;
    }
  };

  const saveConversationId = (id) => {
    try {
      window.localStorage.setItem(storageKey, String(id));
    } catch (error) {
      setStatus('Conversation saving is unavailable in this browser.', true);
    }
  };

  const clearStoredConversationId = () => {
    try {
      window.localStorage.removeItem(storageKey);
    } catch (error) {
      setStatus('Conversation saving is unavailable in this browser.', true);
    }
  };

  function setStatus(message, isError = false) {
    status.textContent = message;
    status.dataset.state = isError ? 'error' : '';
  }

  const appendMessage = (role, content, state = '') => {
    const message = document.createElement('div');
    message.className = `sb-chatbot__message sb-chatbot__message--${role}`;
    if (state) message.classList.add(`sb-chatbot__message--${state}`);
    message.textContent = content;
    messages.append(message);
    messages.scrollTop = messages.scrollHeight;
    return message;
  };

  const resetMessages = () => {
    messages.replaceChildren();
    appendMessage('assistant', 'Hello! How can I help you?').dataset.chatbotGreeting = '';
  };

  const cleanChatQuery = (removeConversation = false) => {
    const url = new URL(window.location.href);
    url.searchParams.delete('new');
    if (removeConversation) url.searchParams.delete('conversation_id');
    window.history.replaceState(null, '', url);
  };

  const setBusy = (busy) => {
    sending = busy;
    input.disabled = busy;
    sendButton.disabled = busy;
    newButton.disabled = busy;
    form.setAttribute('aria-busy', busy ? 'true' : 'false');
  };

  const openPanel = async () => {
    if (!panel.hidden) return;
    returnFocus = document.activeElement instanceof HTMLElement && document.activeElement !== document.body
      ? document.activeElement
      : launcher;
    panel.hidden = false;
    launcher.setAttribute('aria-expanded', 'true');
    input.focus();

    if (sending) return;

    if (activeConversationId) {
      await loadHistory(activeConversationId);
    } else {
      resetMessages();
      setStatus('');
    }
  };

  const closePanel = () => {
    if (panel.hidden) return;
    panel.hidden = true;
    launcher.setAttribute('aria-expanded', 'false');
    if (returnFocus instanceof HTMLElement) returnFocus.focus();
    else launcher.focus();
  };

  const loadHistory = async (conversationId) => {
    const version = ++viewVersion;
    setStatus('Loading conversation…');
    const url = historyUrl.replace('__CONVERSATION__', encodeURIComponent(conversationId));

    try {
      const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });

      if (version !== viewVersion || conversationId !== activeConversationId) return;

      if (response.status === 404) {
        activeConversationId = null;
        clearStoredConversationId();
        resetMessages();
        setStatus('Conversation not found. Start a new chat.', true);
        return;
      }

      if (!response.ok) throw new Error('Could not load conversation history.');
      const data = await response.json();
      if (!Array.isArray(data.messages)) throw new Error('The conversation history is invalid.');

      resetMessages();
      data.messages.forEach((item) => {
        if (['user', 'assistant'].includes(item.role) && typeof item.content === 'string') {
          appendMessage(item.role, item.content);
        }
      });
      saveConversationId(conversationId);
      setStatus('');
    } catch (error) {
      if (version === viewVersion) {
        const message = error instanceof TypeError
          ? 'Network failure while loading the conversation. Please try again.'
          : 'Could not load conversation history. Please try again.';
        setStatus(message, true);
      }
    }
  };

  const startNewChat = () => {
    if (sending) return;
    viewVersion += 1;
    activeConversationId = null;
    clearStoredConversationId();
    resetMessages();
    setStatus('');
    form.reset();
    cleanChatQuery(true);
    input.focus();
  };

  const responseError = (response, data) => {
    if (response.status === 404) return 'Conversation not found. Start a new chat.';
    if (response.status === 422) {
      return data?.errors?.message?.[0] || data?.message || 'Invalid input. Please check your message.';
    }
    if (response.status === 502) {
      return data?.message || 'Ollama is unavailable. Please try again later.';
    }
    return data?.message || 'The assistant could not complete your request.';
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (sending) return;

    const content = input.value.trim();
    if (!content) {
      setStatus('Please enter a message before sending.', true);
      input.focus();
      return;
    }
    if (Array.from(content).length > 2000) {
      setStatus('Messages must be 2000 characters or fewer.', true);
      input.focus();
      return;
    }

    appendMessage('user', content);
    const pendingMessage = appendMessage('assistant', 'Waiting for a response…', 'pending');
    input.value = '';
    setStatus('Sending your message…');
    setBusy(true);

    try {
      const response = await fetch(messageUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
          message: content,
          conversation_id: activeConversationId,
        }),
      });
      const data = await response.json().catch(() => null);

      if (!response.ok) {
        const message = responseError(response, data);
        pendingMessage.textContent = message;
        pendingMessage.classList.remove('sb-chatbot__message--pending');
        pendingMessage.classList.add('sb-chatbot__message--error');
        setStatus(message, true);
        if (response.status === 404) {
          activeConversationId = null;
          clearStoredConversationId();
        }
        return;
      }

      if (data?.success !== true || typeof data.reply !== 'string' || !data.conversation_id) {
        throw new Error('The assistant returned an invalid response.');
      }

      activeConversationId = String(data.conversation_id);
      saveConversationId(activeConversationId);
      pendingMessage.textContent = data.reply;
      pendingMessage.classList.remove('sb-chatbot__message--pending');
      setStatus('');
    } catch (error) {
      const message = error instanceof TypeError
        ? 'Network failure. Please check your connection and try again.'
        : error.message || 'The assistant could not complete your request.';
      pendingMessage.textContent = message;
      pendingMessage.classList.remove('sb-chatbot__message--pending');
      pendingMessage.classList.add('sb-chatbot__message--error');
      setStatus(message, true);
    } finally {
      setBusy(false);
      input.focus();
    }
  });

  launcher.addEventListener('click', openPanel);
  closeButton.addEventListener('click', closePanel);
  newButton.addEventListener('click', startNewChat);

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !panel.hidden) {
      event.preventDefault();
      closePanel();
    }
  });

  const requestedConversationId = widget.dataset.requestedConversationId;
  const startNew = widget.dataset.startNew === '1';
  if (startNew) {
    clearStoredConversationId();
    cleanChatQuery(true);
  }
  activeConversationId = startNew
    ? null
    : requestedConversationId || readStoredConversationId();

  if (widget.dataset.autoOpen === '1') openPanel();
})();
