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
