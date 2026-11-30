import { reactive } from 'vue';

export const translations = {
  pt: {
    home: 'Início',
    about: 'Sobre',
    skills: 'Habilidades',
    contact: 'Contato',
    blog: 'Blog',
    welcome: 'Bem-vindo',
    full_stack_developer: 'Desenvolvedor Full Stack',
    passionate_about_technology: 'Apaixonado por tecnologia e desenvolvimento de soluções inovadoras',
    about_me: 'Sobre Mim',
    about_description:
      'Sou um desenvolvedor Full Stack apaixonado por tecnologia, com experiência em PHP (Laravel, CodeIgniter), Ruby on Rails, Python, Vue.js, React e Node.js. Também trabalho com engenharia assistida por IA, criação de Agent Skills, integrações MCP e automação de fluxos para construir soluções escaláveis com alta velocidade e qualidade.',
    contact_me: 'Entre em Contato',
    skill_ai_description: 'Integração de LLMs (Gemini, OpenAI, Claude), engenharia de prompts e recursos inteligentes',
    skill_agent_skills_description: 'Criação de Agent Skills, servidores MCP, regras e fluxos com agentes autônomos',
    skill_architecture_description: 'APIs RESTful, autenticação, cache com Redis e arquitetura escalável',
    skill_cicd_description: 'Pipelines CI/CD, automação de testes, observabilidade e deploy contínuo',
    skill_ruby_description: 'Desenvolvimento ágil de aplicações web robustas',
    skill_php_description: 'Criação de sistemas escaláveis e APIs RESTful',
    skill_python_description: 'Automação, análise de dados e web development',
    skill_javascript_description: 'Interfaces modernas e experiências interativas',
    skill_database_description: 'Otimização e modelagem de bancos de dados',
    skill_docker_description: 'Containerização e deploy de aplicações',
    skill_git_description: 'Controle de versão e colaboração em equipe',
    ai_section_kicker: 'IA & Engenharia Moderna',
    ai_section_title: 'Uso de IA, Skills e Automação',
    ai_section_subtitle:
      'Como combino inteligência artificial, Agent Skills e ferramentas modernas no desenvolvimento de software real.',
    ai_card_skills_title: 'Agent Skills & Regras',
    ai_card_skills_desc:
      'Criação de skills reutilizáveis, instruções de arquitetura e fluxos padronizados para agentes de código.',
    ai_card_mcp_title: 'MCP & Integrações',
    ai_card_mcp_desc:
      'Integração de agentes a APIs, bancos de dados, Postman, Git e ferramentas de produtividade via Model Context Protocol.',
    ai_card_workflow_title: 'Engenharia Assistida por IA',
    ai_card_workflow_desc:
      'Prototipagem ágil, geração e revisão de código, testes automatizados e documentação viva com foco em qualidade.',
    get_in_touch: 'Entre em Contato',
    contact_description:
      'Estou sempre aberto para discutir novas oportunidades e projetos interessantes. Sinta-se à vontade para entrar em contato!',
    other_contact_methods: 'Outras formas de contato',
    name: 'Nome',
    email: 'E-mail',
    phone: 'Telefone',
    company: 'Empresa',
    subject: 'Assunto',
    message: 'Mensagem',
    send_message: 'Enviar Mensagem',
    sending: 'Enviando...',
    solve_math: 'Resolva a soma para confirmar que você é humano',
    your_answer: 'Sua resposta',
    message_sent_success: 'Mensagem enviada com sucesso! Entrarei em contato em breve.',
    message_send_error: 'Houve um erro ao enviar sua mensagem. Por favor, tente novamente.',
    contact_cooldown_notice: 'Você já enviou uma mensagem recentemente. Aguarde',
    contact_cooldown_suffix: 'para enviar outra.',
    captcha_error: 'Resposta incorreta para a soma matemática.',
    all_rights_reserved: 'Todos os direitos reservados.',
    latest_posts: 'Últimos Artigos do Blog',
    view_all_posts: 'Ver todos os artigos',
    read_more: 'Ler artigo',
    back_to_blog: 'Voltar para o Blog',
    search_posts: 'Buscar artigos...',
    all_categories: 'Todas as categorias',
    all_tags: 'Todas as tags',
    no_posts_found: 'Nenhum artigo encontrado.',
    loading: 'Carregando...',
    views: 'visualizações',
    comments: 'Comentários',
    no_comments: 'Ainda não há comentários. Seja o primeiro a comentar!',
    leave_comment: 'Deixe um comentário',
    reply: 'Responder',
    replying_to: 'Respondendo a',
    cancel_reply: 'Cancelar resposta',
    website: 'Site (opcional)',
    comment_placeholder: 'Escreva seu comentário...',
    submit_comment: 'Enviar Comentário',
    comment_pending_notice:
      'Comentário enviado! Ele será publicado após aprovação. A partir do 3º comentário (após 2 aprovados), suas mensagens são publicadas automaticamente.',
    comment_approved_notice: 'Comentário publicado automaticamente! Obrigado pela participação.',
    comments_disabled: 'Os comentários estão desativados para este artigo.',
    previous: 'Anterior',
    next: 'Próxima',
    privacy_policy: 'Política de Privacidade',
    cookie_banner_text:
      'Utilizamos cookies e armazenamento local para melhorar sua experiência de navegação, salvar preferências de tema/idioma e proteger formulários. Conheça nossa',
    cookie_accept: 'Aceitar',
    cookie_reject: 'Recusar',
    cookie_status_label: 'Sua preferência atual de cookies:',
    cookie_status_accepted: 'Aceitos',
    cookie_status_rejected: 'Recusados',
    cookie_status_unset: 'Não definida',
    cookie_change_btn: 'Alterar preferência de cookies',
    pp_updated: 'Última atualização',
    pp_intro_title: '1. Introdução',
    pp_intro_text:
      'Esta Política de Privacidade descreve como suas informações pessoais são coletadas, utilizadas e protegidas ao visitar, comentar ou entrar em contato através de josecamejo.com.br.',
    pp_collect_title: '2. Informações que Coletamos',
    pp_collect_1: 'Dados fornecidos voluntariamente no formulário de contato (nome, e-mail, telefone, empresa e mensagem).',
    pp_collect_2: 'Dados enviados em comentários do blog (nome, e-mail, site opcional e conteúdo do comentário).',
    pp_collect_3: 'Informações técnicas básicas (endereço IP e User-Agent) utilizadas exclusivamente para segurança, moderação e prevenção contra spam.',
    pp_use_title: '3. Como Usamos suas Informações',
    pp_use_1: 'Responder às mensagens enviadas pelo formulário de contato.',
    pp_use_2: 'Moderar e publicar comentários nos artigos do blog.',
    pp_use_3: 'Proteger o site contra spam e abuso (incluindo controle de intervalo entre envios).',
    pp_cookies_title: '4. Cookies e Armazenamento Local',
    pp_cookies_text:
      'Utilizamos armazenamento local do navegador (localStorage) para salvar sua escolha de idioma (PT/EN/ES), tema claro/escuro, preferência de cookies e o temporizador anti-spam do formulário de contato. Você pode alterar ou limpar essas preferências a qualquer momento.',
    pp_rights_title: '5. Seus Direitos (LGPD / GDPR)',
    pp_rights_text:
      'Você pode solicitar acesso, correção ou exclusão dos seus dados pessoais (como comentários ou mensagens enviadas) a qualquer momento através do formulário de contato.',
  },
  en: {
    home: 'Home',
    about: 'About',
    skills: 'Skills',
    contact: 'Contact',
    blog: 'Blog',
    welcome: 'Welcome',
    full_stack_developer: 'Full Stack Developer',
    passionate_about_technology: 'Passionate about technology and developing innovative solutions',
    about_me: 'About Me',
    about_description:
      'I am a passionate Full Stack developer experienced in PHP (Laravel, CodeIgniter), Ruby on Rails, Python, Vue.js, React, and Node.js. I also focus on AI-assisted engineering, custom Agent Skills, MCP integrations, and workflow automation to ship scalable software faster and cleaner.',
    contact_me: 'Contact Me',
    skill_ai_description: 'LLM integration (Gemini, OpenAI, Claude), prompt engineering, and intelligent features',
    skill_agent_skills_description: 'Building custom Agent Skills, MCP servers, rules, and autonomous agent workflows',
    skill_architecture_description: 'RESTful APIs, authentication, Redis caching, and scalable architecture',
    skill_cicd_description: 'CI/CD pipelines, automated testing, observability, and continuous deployment',
    skill_ruby_description: 'Agile development of robust web applications',
    skill_php_description: 'Creating scalable systems and RESTful APIs',
    skill_python_description: 'Automation, data analysis and web development',
    skill_javascript_description: 'Modern interfaces and interactive experiences',
    skill_database_description: 'Database optimization and modeling',
    skill_docker_description: 'Application containerization and deployment',
    skill_git_description: 'Version control and team collaboration',
    ai_section_kicker: 'AI & Modern Engineering',
    ai_section_title: 'AI Usage, Agent Skills & Automation',
    ai_section_subtitle:
      'How I combine artificial intelligence, custom Agent Skills, and modern tooling in real-world software engineering.',
    ai_card_skills_title: 'Agent Skills & Rules',
    ai_card_skills_desc:
      'Authoring reusable skills, project guidelines, and structured workflows for coding agents.',
    ai_card_mcp_title: 'MCP & Integrations',
    ai_card_mcp_desc:
      'Connecting agents to APIs, databases, Postman, Git, and productivity tools via Model Context Protocol.',
    ai_card_workflow_title: 'AI-Assisted Engineering',
    ai_card_workflow_desc:
      'Rapid prototyping, code generation and review, automated testing, and living documentation with high rigor.',
    get_in_touch: 'Get in Touch',
    contact_description:
      "I'm always open to discussing new opportunities and interesting projects. Feel free to reach out!",
    other_contact_methods: 'Other contact methods',
    name: 'Name',
    email: 'Email',
    phone: 'Phone',
    company: 'Company',
    subject: 'Subject',
    message: 'Message',
    send_message: 'Send Message',
    sending: 'Sending...',
    solve_math: 'Solve the sum to confirm you are human',
    your_answer: 'Your answer',
    message_sent_success: 'Message sent successfully! I will get in touch soon.',
    message_send_error: 'There was an error sending your message. Please try again.',
    contact_cooldown_notice: 'You recently sent a message. Please wait',
    contact_cooldown_suffix: 'before sending another one.',
    captcha_error: 'Incorrect answer to the math problem.',
    all_rights_reserved: 'All rights reserved.',
    latest_posts: 'Latest Blog Posts',
    view_all_posts: 'View all posts',
    read_more: 'Read post',
    back_to_blog: 'Back to Blog',
    search_posts: 'Search posts...',
    all_categories: 'All categories',
    all_tags: 'All tags',
    no_posts_found: 'No posts found.',
    loading: 'Loading...',
    views: 'views',
    comments: 'Comments',
    no_comments: 'No comments yet. Be the first to comment!',
    leave_comment: 'Leave a comment',
    reply: 'Reply',
    replying_to: 'Replying to',
    cancel_reply: 'Cancel reply',
    website: 'Website (optional)',
    comment_placeholder: 'Write your comment...',
    submit_comment: 'Submit Comment',
    comment_pending_notice:
      'Comment submitted! It will be published after approval. After 2 approved comments, future comments are published automatically.',
    comment_approved_notice: 'Comment published automatically! Thanks for joining the conversation.',
    comments_disabled: 'Comments are disabled for this post.',
    previous: 'Previous',
    next: 'Next',
    privacy_policy: 'Privacy Policy',
    cookie_banner_text:
      'We use cookies and local storage to improve your browsing experience, remember theme/language preferences, and protect forms. Read our',
    cookie_accept: 'Accept',
    cookie_reject: 'Reject',
    cookie_status_label: 'Your current cookie preference:',
    cookie_status_accepted: 'Accepted',
    cookie_status_rejected: 'Rejected',
    cookie_status_unset: 'Not set',
    cookie_change_btn: 'Change cookie preference',
    pp_updated: 'Last updated',
    pp_intro_title: '1. Introduction',
    pp_intro_text:
      'This Privacy Policy describes how your personal information is collected, used, and protected when you visit, comment, or get in touch through josecamejo.com.br.',
    pp_collect_title: '2. Information We Collect',
    pp_collect_1: 'Information you voluntarily submit via the contact form (name, email, phone, company, and message).',
    pp_collect_2: 'Information submitted in blog comments (name, email, optional website, and comment content).',
    pp_collect_3: 'Basic technical data (IP address and User-Agent) used strictly for security, moderation, and anti-spam protection.',
    pp_use_title: '3. How We Use Your Information',
    pp_use_1: 'Respond to messages submitted through the contact form.',
    pp_use_2: 'Moderate and publish comments on blog posts.',
    pp_use_3: 'Protect the site against spam and abuse (including submission cooldown limits).',
    pp_cookies_title: '4. Cookies & Local Storage',
    pp_cookies_text:
      'We use browser local storage to save your language choice (PT/EN/ES), light/dark theme, cookie consent preference, and contact form cooldown timer. You can change or clear these preferences at any time.',
    pp_rights_title: '5. Your Rights (LGPD / GDPR)',
    pp_rights_text:
      'You may request access, correction, or deletion of your personal data (such as comments or contact messages) at any time via the contact form.',
  },
  es: {
    home: 'Inicio',
    about: 'Acerca de',
    skills: 'Habilidades',
    contact: 'Contacto',
    blog: 'Blog',
    welcome: 'Bienvenido',
    full_stack_developer: 'Desarrollador Full Stack',
    passionate_about_technology: 'Apasionado por la tecnología y el desarrollo de soluciones innovadoras',
    about_me: 'Acerca de Mí',
    about_description:
      'Soy un desarrollador Full Stack apasionado por la tecnología, con experiencia en PHP (Laravel, CodeIgniter), Ruby on Rails, Python, Vue.js, React y Node.js. También trabajo con ingeniería asistida por IA, creación de Agent Skills, integraciones MCP y automatización de flujos para construir soluciones escalables.',
    contact_me: 'Contáctame',
    skill_ai_description: 'Integración de LLMs (Gemini, OpenAI, Claude), ingeniería de prompts y funciones inteligentes',
    skill_agent_skills_description: 'Creación de Agent Skills, servidores MCP, reglas y flujos con agentes autónomos',
    skill_architecture_description: 'APIs RESTful, autenticación, caché con Redis y arquitectura escalable',
    skill_cicd_description: 'Pipelines CI/CD, pruebas automatizadas, observabilidad y despliegue continuo',
    skill_ruby_description: 'Desarrollo ágil de aplicaciones web robustas',
    skill_php_description: 'Creación de sistemas escalables y APIs RESTful',
    skill_python_description: 'Automatización, análisis de datos y desarrollo web',
    skill_javascript_description: 'Interfaces modernas y experiencias interactivas',
    skill_database_description: 'Optimización y modelado de bases de datos',
    skill_docker_description: 'Containerización y despliegue de aplicaciones',
    skill_git_description: 'Control de versiones y colaboración en equipo',
    ai_section_kicker: 'IA e Ingeniería Moderna',
    ai_section_title: 'Uso de IA, Skills y Automatización',
    ai_section_subtitle:
      'Cómo combino inteligencia artificial, Agent Skills y herramientas modernas en el desarrollo de software real.',
    ai_card_skills_title: 'Agent Skills y Reglas',
    ai_card_skills_desc:
      'Creación de skills reutilizables, guías de arquitectura y flujos estandarizados para agentes de código.',
    ai_card_mcp_title: 'MCP e Integraciones',
    ai_card_mcp_desc:
      'Conexión de agentes con APIs, bases de datos, Postman, Git y herramientas internas mediante Model Context Protocol.',
    ai_card_workflow_title: 'Ingeniería Asistida por IA',
    ai_card_workflow_desc:
      'Prototipado ágil, generación y revisión de código, pruebas automatizadas y documentación viva con rigor técnico.',
    get_in_touch: 'Ponte en Contacto',
    contact_description:
      'Siempre estoy abierto a discutir nuevas oportunidades y proyectos interesantes. ¡No dudes en contactarme!',
    other_contact_methods: 'Otras formas de contacto',
    name: 'Nombre',
    email: 'Correo Electrónico',
    phone: 'Teléfono',
    company: 'Empresa',
    subject: 'Asunto',
    message: 'Mensaje',
    send_message: 'Enviar Mensaje',
    sending: 'Enviando...',
    solve_math: 'Resuelve la suma para confirmar que eres humano',
    your_answer: 'Tu respuesta',
    message_sent_success: '¡Mensaje enviado exitosamente! Me pondré en contacto pronto.',
    message_send_error: 'Hubo un error al enviar tu mensagem. Por favor, inténtalo de nuevo.',
    contact_cooldown_notice: 'Ya enviaste un mensaje recientemente. Espera',
    contact_cooldown_suffix: 'para enviar otro.',
    captcha_error: 'Respuesta incorrecta a la operación matemática.',
    all_rights_reserved: 'Todos los derechos reservados.',
    latest_posts: 'Últimos Artículos del Blog',
    view_all_posts: 'Ver todos los artículos',
    read_more: 'Leer artículo',
    back_to_blog: 'Volver al Blog',
    search_posts: 'Buscar artículos...',
    all_categories: 'Todas las categorías',
    all_tags: 'Todas las etiquetas',
    no_posts_found: 'No se encontraron artículos.',
    loading: 'Cargando...',
    views: 'vistas',
    comments: 'Comentarios',
    no_comments: 'Aún no hay comentarios. ¡Sé el primero en comentar!',
    leave_comment: 'Deja un comentario',
    reply: 'Responder',
    replying_to: 'Respondiendo a',
    cancel_reply: 'Cancelar respuesta',
    website: 'Sitio web (opcional)',
    comment_placeholder: 'Escribe tu comentario...',
    submit_comment: 'Enviar Comentario',
    comment_pending_notice:
      '¡Comentario enviado! Se publicará tras aprobación. Después de 2 comentarios aprobados, los siguientes se publican automáticamente.',
    comment_approved_notice: '¡Comentario publicado automáticamente! Gracias por participar.',
    comments_disabled: 'Los comentarios están desactivados para este artículo.',
    previous: 'Anterior',
    next: 'Siguiente',
    privacy_policy: 'Política de Privacidad',
    cookie_banner_text:
      'Utilizamos cookies y almacenamiento local para mejorar tu experiencia, guardar preferencias de tema/idioma y proteger formularios. Consulta nuestra',
    cookie_accept: 'Aceptar',
    cookie_reject: 'Rechazar',
    cookie_status_label: 'Tu preferencia actual de cookies:',
    cookie_status_accepted: 'Aceptadas',
    cookie_status_rejected: 'Rechazadas',
    cookie_status_unset: 'Sin definir',
    cookie_change_btn: 'Cambiar preferencia de cookies',
    pp_updated: 'Última actualización',
    pp_intro_title: '1. Introducción',
    pp_intro_text:
      'Esta Política de Privacidad describe cómo se recopila, utiliza y protege tu información personal cuando visitas, comentas o nos contactas en josecamejo.com.br.',
    pp_collect_title: '2. Información que Recopilamos',
    pp_collect_1: 'Datos enviados voluntariamente en el formulario de contacto (nombre, correo, teléfono, empresa y mensaje).',
    pp_collect_2: 'Datos enviados en comentarios del blog (nombre, correo, sitio web opcional y texto del comentario).',
    pp_collect_3: 'Información técnica básica (dirección IP y User-Agent) usada exclusivamente para seguridad, moderación y prevención de spam.',
    pp_use_title: '3. Cómo Usamos tu Información',
    pp_use_1: 'Responder a los mensajes enviados desde el formulario de contacto.',
    pp_use_2: 'Moderar y publicar comentarios en los artículos del blog.',
    pp_use_3: 'Proteger el sitio contra spam y abusos (incluyendo el intervalo entre envíos).',
    pp_cookies_title: '4. Cookies y Almacenamiento Local',
    pp_cookies_text:
      'Utilizamos el almacenamiento local del navegador (localStorage) para guardar tu idioma (PT/EN/ES), tema claro/oscuro, preferencia de cookies y el temporizador antispam del contacto. Puedes cambiar estas preferencias en cualquier momento.',
    pp_rights_title: '5. Tus Derechos (LGPD / GDPR)',
    pp_rights_text:
      'Puedes solicitar acceso, corrección o eliminación de tus datos personales (como comentarios o mensajes) en cualquier momento mediante el formulario de contacto.',
  },
};

const SUPPORTED_LOCALES = ['en', 'es', 'pt'];

function detectBrowserLocale() {
  if (typeof navigator === 'undefined') return 'en';

  const candidates = Array.isArray(navigator.languages) && navigator.languages.length
    ? navigator.languages
    : [navigator.language || ''];

  for (const raw of candidates) {
    const base = String(raw).toLowerCase().split(/[-_]/)[0];
    if (SUPPORTED_LOCALES.includes(base)) {
      return base;
    }
  }

  return 'en';
}

function getInitialLocale() {
  const saved = localStorage.getItem('blog_locale');
  if (saved && SUPPORTED_LOCALES.includes(saved)) {
    return saved;
  }
  return detectBrowserLocale();
}

export const i18nState = reactive({
  locale: getInitialLocale(),
});

if (typeof document !== 'undefined') {
  document.documentElement.lang = i18nState.locale;
}

export function setLocale(lang) {
  if (translations[lang]) {
    i18nState.locale = lang;
    localStorage.setItem('blog_locale', lang);
    document.documentElement.lang = lang;
  }
}

export function t(key) {
  return translations[i18nState.locale]?.[key] ?? translations.en[key] ?? key;
}
