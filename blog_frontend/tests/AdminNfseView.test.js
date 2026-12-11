import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import AdminNfseView from '../src/views/admin/AdminNfseView.vue';
import { api } from '../src/services/api';
import { setLocale } from '../src/i18n/messages';

vi.mock('../src/services/api', () => ({
  api: {
    adminListNfse: vi.fn(),
    adminGetNfse: vi.fn(),
    adminCreateNfse: vi.fn(),
    adminResendNfse: vi.fn(),
    adminCancelNfse: vi.fn(),
    adminGetNfseParametros: vi.fn(),
    adminListNfseClientes: vi.fn(),
    adminCreateNfseCliente: vi.fn(),
    adminUpdateNfseCliente: vi.fn(),
    adminDeleteNfseCliente: vi.fn(),
  },
}));

describe('AdminNfseView', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    setLocale('pt');
    api.adminListNfse.mockResolvedValue({
      data: [
        {
          id: 1,
          serie: '00001',
          numero_dps: 1,
          dps_id: 'DPS352050921234567800019500001000000000000001',
          ambiente: 'homologacao',
          status: 'erro_transporte',
          tomador_documento: '12345678901',
          tomador_nome: 'Tomador Teste',
          servico_codigo_trib_nac: '010701',
          servico_descricao: 'Consultoria de software',
          valor_servico: '1500.00',
          chave_acesso: null,
          dps_xml: '<DPS/>',
          nfse_xml: null,
          ultimo_retorno_json: '{"error":"timeout"}',
        },
      ],
      config: {
        ambiente: 'homologacao',
        municipio_ibge: '3520509',
        serie: '00001',
        schema_version: '1.01',
        cnpj_configured: false,
        im_configured: false,
        cert_configured: false,
        key_configured: false,
      },
      meta: { current_page: 1, per_page: 20, total: 1, last_page: 1 },
    });

    api.adminListNfseClientes.mockResolvedValue({
      data: [
        {
          id: 10,
          documento: '12345678000195',
          tipo_pessoa: 'PJ',
          nome: 'Acme Tecnologia Ltda',
          email: 'financeiro@acme.com.br',
          cidade: 'Indaiatuba',
          uf: 'SP',
          codigo_municipio_ibge: '3520509',
        },
      ],
      meta: { current_page: 1, per_page: 20, total: 1, last_page: 1 },
    });
  });

  it('renders emissions list, config warning, and idempotent resend action', async () => {
    const wrapper = mount(AdminNfseView);
    await flushPromises();

    expect(wrapper.text()).toContain('NFS-e Nacional — Indaiatuba/SP');
    expect(wrapper.text()).toContain('IBGE 3520509');
    expect(wrapper.text()).toContain('Tomador Teste');
    expect(wrapper.text()).toContain('Reenviar');

    api.adminResendNfse.mockResolvedValue({
      data: { id: 1, numero_dps: 1, status: 'autorizada' },
    });

    const resendBtn = wrapper.findAll('button').find((b) => b.text().includes('Reenviar'));
    expect(resendBtn).toBeTruthy();
    await resendBtn.trigger('click');
    await flushPromises();

    expect(api.adminResendNfse).toHaveBeenCalledWith(1);
  });

  it('allows searching and selecting a saved client to auto-fill the emission form', async () => {
    const wrapper = mount(AdminNfseView);
    await flushPromises();

    const searchInput = wrapper.find('#nfse-client-search');
    await searchInput.trigger('focus');
    await flushPromises();

    const suggestion = wrapper.find('.nfse-picker-item');
    expect(suggestion.exists()).toBe(true);
    expect(suggestion.text()).toContain('Acme Tecnologia Ltda');

    await suggestion.trigger('mousedown');
    await flushPromises();

    expect(wrapper.find('#nfse-doc').element.value).toBe('12345678000195');
    expect(wrapper.find('#nfse-nome').element.value).toBe('Acme Tecnologia Ltda');
    expect(wrapper.find('#nfse-email').element.value).toBe('financeiro@acme.com.br');
  });

  it('switches to Clientes tab and renders saved clients CRUD list', async () => {
    const wrapper = mount(AdminNfseView);
    await flushPromises();

    const clientsTabBtn = wrapper.findAll('button').find((b) => b.text().includes('Clientes (Tomadores)'));
    expect(clientsTabBtn).toBeTruthy();
    await clientsTabBtn.trigger('click');
    await flushPromises();

    expect(wrapper.text()).toContain('Acme Tecnologia Ltda');
    expect(wrapper.text()).toContain('12345678000195');
    expect(wrapper.text()).toContain('Emitir NFS-e');
  });

  it('supports switching UI strings to EN and ES', async () => {
    const wrapper = mount(AdminNfseView);
    await flushPromises();

    setLocale('en');
    await flushPromises();
    expect(wrapper.text()).toContain('National NFS-e — Indaiatuba/SP');

    setLocale('es');
    await flushPromises();
    expect(wrapper.text()).toContain('Emisiones Registradas');
  });
});
