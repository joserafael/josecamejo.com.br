<template>
  <div class="nfse-page">
    <div class="admin-page-head">
      <div>
        <h1>{{ t('nfse_title') }}</h1>
        <p>{{ t('nfse_subtitle') }}</p>
      </div>
      <div style="display: flex; gap: 8px; flex-wrap: wrap">
        <button
          v-if="activeSection === 'emissoes'"
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="loading"
          @click="loadEmissions()"
        >
          <i class="fas fa-sync-alt" :class="{ 'fa-spin': loading }"></i>
          <span>{{ t('nfse_refresh') }}</span>
        </button>
        <button
          v-if="activeSection === 'emissoes'"
          type="button"
          class="btn btn-primary btn-sm"
          @click="showForm = !showForm"
        >
          <i :class="showForm ? 'fas fa-minus' : 'fas fa-plus'"></i>
          <span>{{ showForm ? t('nfse_hide_form') : t('nfse_toggle_form') }}</span>
        </button>
        <button
          v-if="activeSection === 'clientes'"
          type="button"
          class="btn btn-primary btn-sm"
          @click="openClientModal()"
        >
          <i class="fas fa-user-plus"></i>
          <span>{{ t('nfse_clients_new') }}</span>
        </button>
      </div>
    </div>

    <!-- Section Switcher Tabs (Emissões vs Clientes) -->
    <div class="nfse-section-tabs">
      <button
        type="button"
        class="btn btn-sm"
        :class="activeSection === 'emissoes' ? 'btn-primary' : 'btn-secondary'"
        @click="activeSection = 'emissoes'"
      >
        <i class="fas fa-file-invoice-dollar"></i>
        <span>{{ t('nfse_tab_emissoes') }} ({{ meta.total }})</span>
      </button>
      <button
        type="button"
        class="btn btn-sm"
        :class="activeSection === 'clientes' ? 'btn-primary' : 'btn-secondary'"
        @click="switchToClientes"
      >
        <i class="fas fa-address-book"></i>
        <span>{{ t('nfse_tab_clientes') }} ({{ clientsMeta.total }})</span>
      </button>
    </div>

    <!-- Safe Environment / Readiness Banner -->
    <div v-if="config" class="card-surface nfse-env-bar">
      <div class="nfse-env-meta">
        <span class="status-pill" :class="config.ambiente === 'producao' ? 'nfse-pill-prod' : 'nfse-pill-homolog'">
          {{ config.ambiente === 'producao' ? t('nfse_env_producao') : t('nfse_env_homologacao') }}
        </span>
        <span class="mono-meta">IBGE {{ config.municipio_ibge }}</span>
        <span class="mono-meta">Série {{ config.serie || '—' }}</span>
        <span class="mono-meta">Schema v{{ config.schema_version }}</span>
      </div>
      <div
        v-if="!config.cnpj_configured || !config.cert_configured || !config.key_configured"
        class="alert alert-warning"
        style="margin-top: 12px; margin-bottom: 0"
      >
        <i class="fas fa-exclamation-triangle"></i>
        <span>{{ t('nfse_config_warning') }}</span>
      </div>
    </div>

    <!-- Feedback Banners -->
    <div v-if="feedbackSuccess" class="alert alert-success" style="margin-bottom: 16px">
      <i class="fas fa-check-circle"></i>
      <span>{{ feedbackSuccess }}</span>
    </div>
    <div v-if="feedbackError" class="alert alert-error" style="margin-bottom: 16px">
      <i class="fas fa-exclamation-circle"></i>
      <span>{{ feedbackError }}</span>
    </div>

    <!-- ==================== TAB 1: EMISSÕES ==================== -->
    <template v-if="activeSection === 'emissoes'">
      <!-- New DPS Emission Form -->
      <div v-if="showForm" class="card-surface" style="margin-bottom: 24px">
        <h2 class="nfse-section-title">{{ t('nfse_new_title') }}</h2>

        <!-- Saved Client Autocomplete Picker -->
        <div class="nfse-client-picker">
          <div class="form-group" style="margin-bottom: 0">
            <label for="nfse-client-search">{{ t('nfse_client_picker_label') }}</label>
            <div class="nfse-picker-row">
              <div class="nfse-picker-input-wrap">
                <i class="fas fa-search nfse-picker-icon"></i>
                <input
                  id="nfse-client-search"
                  v-model="pickerQuery"
                  type="text"
                  autocomplete="off"
                  :placeholder="t('nfse_client_picker_placeholder')"
                  @input="onPickerInput"
                  @focus="onPickerFocus"
                  @blur="onPickerBlur"
                />
              </div>
              <button
                v-if="selectedClient"
                type="button"
                class="btn btn-secondary btn-sm"
                @click="clearSelectedClient"
              >
                <i class="fas fa-times"></i>
                <span>{{ t('nfse_client_clear') }}</span>
              </button>
            </div>
          </div>

          <div v-if="selectedClient" class="nfse-selected-chip">
            <i class="fas fa-user-check"></i>
            <span>
              <strong>{{ t('nfse_client_selected') }}:</strong>
              {{ selectedClient.nome }} ({{ selectedClient.documento }})
            </span>
          </div>

          <ul v-if="pickerOpen && pickerResults.length" class="nfse-picker-dropdown">
            <li
              v-for="client in pickerResults"
              :key="client.id"
              class="nfse-picker-item"
              @mousedown.prevent="applyClientToForm(client)"
            >
              <div>
                <strong>{{ client.nome }}</strong>
                <span v-if="client.cidade" class="mono-faint"> · {{ client.cidade }}/{{ client.uf }}</span>
              </div>
              <div class="mono-faint">
                {{ client.documento }}
                <span v-if="client.email"> · {{ client.email }}</span>
              </div>
            </li>
          </ul>
        </div>

        <form class="form-grid" @submit.prevent="submitEmission">
          <div class="nfse-form-row">
            <div class="form-group">
              <label for="nfse-doc">{{ t('nfse_tomador_doc') }} *</label>
              <input
                id="nfse-doc"
                v-model="form.tomador_documento"
                type="text"
                required
                placeholder="000.000.000-00 / 00.000.000/0001-00"
              />
            </div>

            <div class="form-group">
              <label for="nfse-nome">{{ t('nfse_tomador_nome') }} *</label>
              <input
                id="nfse-nome"
                v-model="form.tomador_nome"
                type="text"
                required
                placeholder="Cliente Exemplo Ltda"
              />
            </div>

            <div class="form-group">
              <label for="nfse-email">{{ t('nfse_tomador_email') }}</label>
              <input
                id="nfse-email"
                v-model="form.tomador_email"
                type="email"
                placeholder="financeiro@cliente.com.br"
              />
            </div>
          </div>

          <label v-if="!selectedClient" class="checkbox-chip" style="width: fit-content">
            <input v-model="saveRecipientAsClient" type="checkbox" />
            <span>{{ t('nfse_client_save_on_emit') }}</span>
          </label>

          <div class="nfse-form-row">
            <div class="form-group">
              <label for="nfse-ctrib">{{ t('nfse_ctribnac') }} *</label>
              <div style="display: flex; gap: 8px">
                <input
                  id="nfse-ctrib"
                  v-model="form.servico_codigo_trib_nac"
                  type="text"
                  required
                  placeholder="010701"
                  style="flex: 1"
                />
                <button
                  type="button"
                  class="btn btn-secondary btn-sm"
                  :disabled="checkingParams || !form.servico_codigo_trib_nac"
                  @click="queryMunicipalParams"
                >
                  <i class="fas fa-search"></i>
                  <span>{{ checkingParams ? t('nfse_checking_params') : t('nfse_check_params') }}</span>
                </button>
              </div>
            </div>

            <div class="form-group">
              <label for="nfse-compet">{{ t('nfse_competencia') }}</label>
              <input id="nfse-compet" v-model="form.d_compet" type="date" />
            </div>

            <div class="form-group">
              <label for="nfse-valor">{{ t('nfse_valor') }} *</label>
              <input
                id="nfse-valor"
                v-model="form.valor_servico"
                type="number"
                step="0.01"
                min="0.01"
                required
                placeholder="1500.00"
              />
            </div>
          </div>

          <div class="nfse-form-row">
            <div class="form-group">
              <label for="nfse-ret">{{ t('nfse_retencao') }}</label>
              <select id="nfse-ret" v-model="form.tp_ret_issqn">
                <option value="1">{{ t('nfse_ret_1') }}</option>
                <option value="2">{{ t('nfse_ret_2') }}</option>
                <option value="3">{{ t('nfse_ret_3') }}</option>
              </select>
            </div>

            <div class="form-group">
              <label for="nfse-aliq">{{ t('nfse_aliquota') }}</label>
              <input
                id="nfse-aliq"
                v-model="form.aliquota_issqn"
                type="number"
                step="0.01"
                min="0"
                max="100"
                placeholder="2.00"
              />
            </div>
          </div>

          <div class="form-group">
            <label for="nfse-desc">{{ t('nfse_descricao') }} *</label>
            <textarea
              id="nfse-desc"
              v-model="form.servico_descricao"
              rows="3"
              required
              placeholder="Desenvolvimento e consultoria em engenharia de software..."
            ></textarea>
          </div>

          <!-- Municipal Parameter Result Box -->
          <div v-if="paramsResult" class="nfse-params-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px">
              <strong style="font-size: 0.85rem">{{ t('nfse_params_title') }}</strong>
              <button type="button" class="btn btn-secondary btn-sm" @click="paramsResult = null">
                <i class="fas fa-times"></i>
              </button>
            </div>
            <pre class="nfse-code-pre">{{ formatJson(paramsResult) }}</pre>
          </div>

          <div>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="submitting">
              <i class="fas fa-paper-plane"></i>
              <span>{{ submitting ? t('nfse_submitting') : t('nfse_submit') }}</span>
            </button>
          </div>
        </form>
      </div>

      <!-- Emissions Table Panel -->
      <div class="admin-panel">
        <div class="admin-panel-header nfse-table-header">
          <h2>{{ t('nfse_list_title') }} ({{ meta.total }})</h2>

          <div class="nfse-filters">
            <select v-model="filters.ambiente" aria-label="Ambiente" @change="onFilterChange">
              <option value="">{{ t('nfse_filter_all_env') }}</option>
              <option value="homologacao">{{ t('nfse_env_homologacao') }}</option>
              <option value="producao">{{ t('nfse_env_producao') }}</option>
            </select>

            <select v-model="filters.status" aria-label="Status" @change="onFilterChange">
              <option value="">{{ t('nfse_filter_all_status') }}</option>
              <option value="reservada">{{ t('nfse_status_reservada') }}</option>
              <option value="enviada">{{ t('nfse_status_enviada') }}</option>
              <option value="autorizada">{{ t('nfse_status_autorizada') }}</option>
              <option value="rejeitada">{{ t('nfse_status_rejeitada') }}</option>
              <option value="cancelada">{{ t('nfse_status_cancelada') }}</option>
              <option value="erro_transporte">{{ t('nfse_status_erro_transporte') }}</option>
            </select>
          </div>
        </div>

        <p v-if="!loading && !emissions.length" class="nfse-empty">
          {{ t('nfse_empty') }}
        </p>

        <div v-else class="nfse-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>{{ t('nfse_col_num') }}</th>
                <th>{{ t('nfse_col_ids') }}</th>
                <th>{{ t('nfse_col_tomador') }}</th>
                <th>{{ t('nfse_col_servico') }}</th>
                <th>{{ t('nfse_col_valor') }}</th>
                <th>{{ t('nfse_col_status') }}</th>
                <th>{{ t('nfse_col_actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in emissions" :key="item.id">
                <td>
                  <div class="mono-strong">{{ item.serie }} / #{{ item.numero_dps }}</div>
                  <div class="mono-faint">{{ item.ambiente }}</div>
                </td>
                <td>
                  <div class="mono-faint" :title="item.dps_id">{{ truncate(item.dps_id, 26) }}</div>
                  <div v-if="item.chave_acesso" class="mono-faint" :title="item.chave_acesso">
                    NFSe: {{ truncate(item.chave_acesso, 22) }}
                  </div>
                </td>
                <td>
                  <div style="font-weight: 600; font-size: 0.9rem">{{ item.tomador_nome }}</div>
                  <div class="mono-faint">{{ item.tomador_documento }}</div>
                </td>
                <td>
                  <div class="mono-faint">cTribNac {{ item.servico_codigo_trib_nac }}</div>
                  <div style="font-size: 0.85rem; color: var(--text-muted)">
                    {{ truncate(item.servico_descricao, 48) }}
                  </div>
                </td>
                <td class="mono-strong">{{ formatCurrency(item.valor_servico) }}</td>
                <td>
                  <span class="status-pill" :class="statusClass(item.status)">
                    {{ statusLabel(item.status) }}
                  </span>
                </td>
                <td>
                  <div class="nfse-actions">
                    <button
                      v-if="canResend(item.status)"
                      type="button"
                      class="btn btn-secondary btn-sm"
                      :disabled="busyId === item.id"
                      @click="resendEmission(item)"
                    >
                      <i class="fas fa-redo"></i>
                      <span>{{ t('nfse_action_resend') }}</span>
                    </button>

                    <button
                      v-if="item.status === 'autorizada'"
                      type="button"
                      class="btn btn-danger btn-sm"
                      :disabled="busyId === item.id"
                      @click="openCancelModal(item)"
                    >
                      <i class="fas fa-ban"></i>
                      <span>{{ t('nfse_action_cancel') }}</span>
                    </button>

                    <button type="button" class="btn btn-secondary btn-sm" @click="openXmlModal(item)">
                      <i class="fas fa-code"></i>
                      <span>{{ t('nfse_action_xml') }}</span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="meta.last_page > 1" class="nfse-pagination">
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            :disabled="meta.current_page <= 1"
            @click="goToPage(meta.current_page - 1)"
          >
            {{ t('nfse_prev') }}
          </button>
          <span class="mono-faint">{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            :disabled="meta.current_page >= meta.last_page"
            @click="goToPage(meta.current_page + 1)"
          >
            {{ t('nfse_next') }}
          </button>
        </div>
      </div>
    </template>

    <!-- ==================== TAB 2: CLIENTES (TOMADORES) ==================== -->
    <template v-else>
      <div class="admin-panel">
        <div class="admin-panel-header nfse-table-header">
          <h2>{{ t('nfse_clients_title') }} ({{ clientsMeta.total }})</h2>

          <div class="nfse-filters">
            <input
              v-model="clientsSearch"
              type="text"
              class="nfse-search-input"
              :placeholder="t('nfse_clients_search_placeholder')"
              @input="onClientsSearchInput"
            />
          </div>
        </div>

        <p v-if="!loadingClients && !clients.length" class="nfse-empty">
          {{ t('nfse_clients_empty') }}
        </p>

        <div v-else class="nfse-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>{{ t('nfse_clients_col_doc') }}</th>
                <th>{{ t('nfse_clients_col_nome') }}</th>
                <th>{{ t('nfse_clients_col_contato') }}</th>
                <th>{{ t('nfse_clients_col_cidade') }}</th>
                <th>{{ t('nfse_col_actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="client in clients" :key="client.id">
                <td>
                  <div class="mono-strong">{{ client.documento }}</div>
                  <span class="status-pill nfse-pill-neutral" style="font-size: 0.68rem">
                    {{ client.tipo_pessoa }}
                  </span>
                </td>
                <td>
                  <div style="font-weight: 600; font-size: 0.92rem">{{ client.nome }}</div>
                  <div v-if="client.inscricao_municipal" class="mono-faint">
                    IM: {{ client.inscricao_municipal }}
                  </div>
                </td>
                <td>
                  <div v-if="client.email" class="mono-faint">{{ client.email }}</div>
                  <div v-if="client.telefone" class="mono-faint">{{ client.telefone }}</div>
                </td>
                <td>
                  <div v-if="client.cidade || client.uf" style="font-size: 0.86rem">
                    {{ client.cidade || '—' }}<span v-if="client.uf"> / {{ client.uf }}</span>
                  </div>
                  <div v-if="client.codigo_municipio_ibge" class="mono-faint">
                    IBGE {{ client.codigo_municipio_ibge }}
                  </div>
                </td>
                <td>
                  <div class="nfse-actions">
                    <button
                      type="button"
                      class="btn btn-primary btn-sm"
                      @click="startEmissionForClient(client)"
                    >
                      <i class="fas fa-file-invoice"></i>
                      <span>{{ t('nfse_clients_action_emit') }}</span>
                    </button>
                    <button
                      type="button"
                      class="btn btn-secondary btn-sm"
                      @click="openClientModal(client)"
                    >
                      <i class="fas fa-edit"></i>
                      <span>{{ t('nfse_clients_action_edit') }}</span>
                    </button>
                    <button
                      type="button"
                      class="btn btn-danger btn-sm"
                      @click="deleteClient(client)"
                    >
                      <i class="fas fa-trash"></i>
                      <span>{{ t('nfse_clients_action_delete') }}</span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="clientsMeta.last_page > 1" class="nfse-pagination">
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            :disabled="clientsMeta.current_page <= 1"
            @click="loadClients(clientsMeta.current_page - 1)"
          >
            {{ t('nfse_prev') }}
          </button>
          <span class="mono-faint">{{ clientsMeta.current_page }} / {{ clientsMeta.last_page }}</span>
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            :disabled="clientsMeta.current_page >= clientsMeta.last_page"
            @click="loadClients(clientsMeta.current_page + 1)"
          >
            {{ t('nfse_next') }}
          </button>
        </div>
      </div>
    </template>

    <!-- Client Create / Edit Modal -->
    <div v-if="clientModalOpen" class="nfse-modal-backdrop" @click.self="closeClientModal">
      <div class="card-surface nfse-modal nfse-modal-wide">
        <div class="nfse-modal-head">
          <h3>{{ editingClientId ? t('nfse_clients_edit') : t('nfse_clients_new') }}</h3>
          <button type="button" class="btn btn-secondary btn-sm" @click="closeClientModal">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <form class="form-grid" @submit.prevent="saveClient">
          <div class="nfse-form-row">
            <div class="form-group">
              <label for="cli-doc">{{ t('nfse_clients_col_doc') }} *</label>
              <input
                id="cli-doc"
                v-model="clientForm.documento"
                type="text"
                required
                placeholder="000.000.000-00 / 00.000.000/0001-00"
              />
            </div>

            <div class="form-group">
              <label for="cli-nome">{{ t('nfse_clients_col_nome') }} *</label>
              <input id="cli-nome" v-model="clientForm.nome" type="text" required />
            </div>
          </div>

          <div class="nfse-form-row">
            <div class="form-group">
              <label for="cli-email">{{ t('email') }}</label>
              <input id="cli-email" v-model="clientForm.email" type="email" />
            </div>

            <div class="form-group">
              <label for="cli-tel">{{ t('phone') }}</label>
              <input id="cli-tel" v-model="clientForm.telefone" type="text" />
            </div>

            <div class="form-group">
              <label for="cli-im">{{ t('nfse_client_field_im') }}</label>
              <input id="cli-im" v-model="clientForm.inscricao_municipal" type="text" />
            </div>
          </div>

          <div class="nfse-form-row">
            <div class="form-group">
              <label for="cli-cep">{{ t('nfse_client_field_cep') }}</label>
              <input id="cli-cep" v-model="clientForm.cep" type="text" placeholder="13330-000" />
            </div>

            <div class="form-group">
              <label for="cli-log">{{ t('nfse_client_field_logradouro') }}</label>
              <input id="cli-log" v-model="clientForm.logradouro" type="text" />
            </div>

            <div class="form-group">
              <label for="cli-num">{{ t('nfse_client_field_numero') }}</label>
              <input id="cli-num" v-model="clientForm.numero" type="text" />
            </div>
          </div>

          <div class="nfse-form-row">
            <div class="form-group">
              <label for="cli-comp">{{ t('nfse_client_field_complemento') }}</label>
              <input id="cli-comp" v-model="clientForm.complemento" type="text" />
            </div>

            <div class="form-group">
              <label for="cli-bairro">{{ t('nfse_client_field_bairro') }}</label>
              <input id="cli-bairro" v-model="clientForm.bairro" type="text" />
            </div>

            <div class="form-group">
              <label for="cli-cidade">{{ t('nfse_client_field_cidade') }}</label>
              <input id="cli-cidade" v-model="clientForm.cidade" type="text" />
            </div>
          </div>

          <div class="nfse-form-row">
            <div class="form-group">
              <label for="cli-uf">{{ t('nfse_client_field_uf') }}</label>
              <input id="cli-uf" v-model="clientForm.uf" type="text" maxlength="2" placeholder="SP" />
            </div>

            <div class="form-group">
              <label for="cli-ibge">{{ t('nfse_client_field_ibge') }}</label>
              <input id="cli-ibge" v-model="clientForm.codigo_municipio_ibge" type="text" maxlength="7" placeholder="3520509" />
            </div>
          </div>

          <div class="form-group">
            <label for="cli-obs">{{ t('nfse_client_field_obs') }}</label>
            <textarea id="cli-obs" v-model="clientForm.observacoes" rows="2"></textarea>
          </div>

          <div style="display: flex; justify-content: flex-end; gap: 8px">
            <button type="button" class="btn btn-secondary btn-sm" @click="closeClientModal">
              {{ t('nfse_close') }}
            </button>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="savingClient">
              <i class="fas fa-save"></i>
              <span>{{ savingClient ? t('nfse_client_saving') : t('nfse_client_save_btn') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Cancel Confirmation Modal -->
    <div v-if="cancelTarget" class="nfse-modal-backdrop" @click.self="closeCancelModal">
      <div class="card-surface nfse-modal">
        <div class="nfse-modal-head">
          <h3>{{ t('nfse_cancel_title') }}</h3>
          <button type="button" class="btn btn-secondary btn-sm" @click="closeCancelModal">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <p class="alert alert-warning" style="margin-bottom: 16px">
          <i class="fas fa-exclamation-triangle"></i>
          <span>{{ t('nfse_cancel_warn') }}</span>
        </p>

        <p class="mono-faint" style="margin-bottom: 14px">
          DPS #{{ cancelTarget.numero_dps }} · {{ cancelTarget.tomador_nome }} · {{ formatCurrency(cancelTarget.valor_servico) }}
        </p>

        <form class="form-grid" @submit.prevent="confirmCancel">
          <div class="form-group">
            <label for="cancel-cmotivo">{{ t('nfse_cancel_motivo_code') }}</label>
            <select id="cancel-cmotivo" v-model.number="cancelForm.c_motivo" required>
              <option :value="1">{{ t('nfse_cancel_motivo_1') }}</option>
              <option :value="2">{{ t('nfse_cancel_motivo_2') }}</option>
              <option :value="9">{{ t('nfse_cancel_motivo_9') }}</option>
            </select>
          </div>

          <div class="form-group">
            <label for="cancel-xmotivo">{{ t('nfse_cancel_motivo_desc') }}</label>
            <textarea
              id="cancel-xmotivo"
              v-model="cancelForm.x_motivo"
              rows="3"
              minlength="15"
              maxlength="255"
              required
            ></textarea>
          </div>

          <div style="display: flex; justify-content: flex-end; gap: 8px">
            <button type="button" class="btn btn-secondary btn-sm" @click="closeCancelModal">
              {{ t('nfse_close') }}
            </button>
            <button type="submit" class="btn btn-danger btn-sm" :disabled="cancelling">
              <i class="fas fa-ban"></i>
              <span>{{ cancelling ? t('nfse_cancel_submitting') : t('nfse_cancel_confirm') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- XML & Return Inspector Modal -->
    <div v-if="xmlTarget" class="nfse-modal-backdrop" @click.self="xmlTarget = null">
      <div class="card-surface nfse-modal nfse-modal-wide">
        <div class="nfse-modal-head">
          <div>
            <h3>{{ t('nfse_xml_modal_title') }}</h3>
            <p class="mono-faint" style="margin-top: 2px">{{ xmlTarget.dps_id }}</p>
          </div>
          <button type="button" class="btn btn-secondary btn-sm" @click="xmlTarget = null">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <div class="nfse-tabs">
          <button
            type="button"
            class="btn btn-sm"
            :class="xmlTab === 'nfse' ? 'btn-primary' : 'btn-secondary'"
            @click="xmlTab = 'nfse'"
          >
            {{ t('nfse_tab_nfse_xml') }}
          </button>
          <button
            type="button"
            class="btn btn-sm"
            :class="xmlTab === 'dps' ? 'btn-primary' : 'btn-secondary'"
            @click="xmlTab = 'dps'"
          >
            {{ t('nfse_tab_dps_xml') }}
          </button>
          <button
            type="button"
            class="btn btn-sm"
            :class="xmlTab === 'retorno' ? 'btn-primary' : 'btn-secondary'"
            @click="xmlTab = 'retorno'"
          >
            {{ t('nfse_tab_retorno') }}
          </button>
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            style="margin-left: auto"
            :disabled="!activeXmlContent"
            @click="copyActiveContent"
          >
            <i class="fas fa-copy"></i>
            <span>{{ copied ? t('nfse_copied') : t('nfse_copy') }}</span>
          </button>
        </div>

        <pre class="nfse-code-pre nfse-code-tall">{{ activeXmlContent || t('nfse_no_xml') }}</pre>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { api } from '../../services/api';
import { t } from '../../i18n/messages';

const activeSection = ref('emissoes');

// Emissions state
const emissions = ref([]);
const config = ref(null);
const loading = ref(false);
const submitting = ref(false);
const checkingParams = ref(false);
const cancelling = ref(false);
const busyId = ref(null);
const showForm = ref(true);

const feedbackSuccess = ref('');
const feedbackError = ref('');
const paramsResult = ref(null);

const meta = reactive({
  current_page: 1,
  per_page: 20,
  total: 0,
  last_page: 1,
});

const filters = reactive({
  ambiente: '',
  status: '',
});

const todayIso = new Date().toISOString().slice(0, 10);

const form = reactive({
  cliente_id: null,
  tomador_documento: '',
  tomador_nome: '',
  tomador_email: '',
  servico_codigo_trib_nac: '010701',
  servico_descricao: '',
  valor_servico: '',
  d_compet: todayIso,
  tp_ret_issqn: '1',
  aliquota_issqn: '',
});

const saveRecipientAsClient = ref(false);

// Client picker state (inside emission form)
const pickerQuery = ref('');
const pickerResults = ref([]);
const pickerOpen = ref(false);
const selectedClient = ref(null);
let pickerTimer = null;

// Clients CRUD state
const clients = ref([]);
const loadingClients = ref(false);
const clientsSearch = ref('');
const clientsMeta = reactive({
  current_page: 1,
  per_page: 20,
  total: 0,
  last_page: 1,
});
let clientsSearchTimer = null;

const clientModalOpen = ref(false);
const editingClientId = ref(null);
const savingClient = ref(false);
const clientForm = reactive({
  documento: '',
  nome: '',
  email: '',
  telefone: '',
  inscricao_municipal: '',
  cep: '',
  logradouro: '',
  numero: '',
  complemento: '',
  bairro: '',
  cidade: '',
  uf: '',
  codigo_municipio_ibge: '',
  observacoes: '',
});

// Modals
const cancelTarget = ref(null);
const cancelForm = reactive({
  c_motivo: 2,
  x_motivo: '',
});

const xmlTarget = ref(null);
const xmlTab = ref('nfse');
const copied = ref(false);

const activeXmlContent = computed(() => {
  if (!xmlTarget.value) return '';
  if (xmlTab.value === 'nfse') return xmlTarget.value.nfse_xml || '';
  if (xmlTab.value === 'dps') return xmlTarget.value.dps_xml || '';
  if (!xmlTarget.value.ultimo_retorno_json) return '';
  try {
    return JSON.stringify(JSON.parse(xmlTarget.value.ultimo_retorno_json), null, 2);
  } catch {
    return xmlTarget.value.ultimo_retorno_json;
  }
});

function clearFeedback() {
  feedbackSuccess.value = '';
  feedbackError.value = '';
}

// ==================== EMISSIONS ====================

async function loadEmissions(page = meta.current_page) {
  loading.value = true;
  try {
    const res = await api.adminListNfse({
      page,
      per_page: meta.per_page,
      ambiente: filters.ambiente || undefined,
      status: filters.status || undefined,
    });
    emissions.value = res.data || [];
    config.value = res.config || null;
    if (res.meta) {
      meta.current_page = res.meta.current_page;
      meta.per_page = res.meta.per_page;
      meta.total = res.meta.total;
      meta.last_page = res.meta.last_page;
    }
  } catch (err) {
    feedbackError.value = err.message || 'Erro ao carregar emissões NFS-e.';
  } finally {
    loading.value = false;
  }
}

function onFilterChange() {
  meta.current_page = 1;
  loadEmissions(1);
}

function goToPage(page) {
  meta.current_page = page;
  loadEmissions(page);
}

async function submitEmission() {
  clearFeedback();
  submitting.value = true;
  try {
    // Optionally save new recipient into nfse_clientes before emitting
    let clienteId = form.cliente_id;
    if (!clienteId && saveRecipientAsClient.value) {
      try {
        const saved = await api.adminCreateNfseCliente({
          documento: form.tomador_documento,
          nome: form.tomador_nome,
          email: form.tomador_email || undefined,
        });
        clienteId = saved.data?.id || null;
        await loadClients(1);
      } catch {
        // Ignore duplicate client error so emission still proceeds
      }
    }

    const payload = {
      cliente_id: clienteId || undefined,
      tomador_documento: form.tomador_documento,
      tomador_nome: form.tomador_nome,
      tomador_email: form.tomador_email || undefined,
      servico_codigo_trib_nac: form.servico_codigo_trib_nac,
      servico_descricao: form.servico_descricao,
      valor_servico: Number(form.valor_servico),
      d_compet: form.d_compet || undefined,
      tp_ret_issqn: form.tp_ret_issqn,
      aliquota_issqn: form.aliquota_issqn !== '' ? Number(form.aliquota_issqn) : undefined,
    };

    const res = await api.adminCreateNfse(payload);
    const created = res.data;
    feedbackSuccess.value = `DPS #${created.numero_dps} (${created.dps_id}) — status: ${statusLabel(created.status)}.`;
    clearSelectedClient();
    form.tomador_documento = '';
    form.tomador_nome = '';
    form.tomador_email = '';
    form.servico_descricao = '';
    form.valor_servico = '';
    saveRecipientAsClient.value = false;
    await loadEmissions(1);
  } catch (err) {
    const returned = err.data?.data;
    if (returned) {
      feedbackError.value = `DPS #${returned.numero_dps} salva com status "${statusLabel(returned.status)}". Você pode usar Reenviar (idempotente) ou inspecionar o retorno JSON.`;
      await loadEmissions(1);
    } else {
      feedbackError.value = err.message || 'Erro ao emitir DPS.';
    }
  } finally {
    submitting.value = false;
  }
}

async function resendEmission(item) {
  clearFeedback();
  busyId.value = item.id;
  try {
    const res = await api.adminResendNfse(item.id);
    const updated = res.data;
    feedbackSuccess.value = `DPS #${updated.numero_dps} reenviada — status: ${statusLabel(updated.status)}.`;
    await loadEmissions(meta.current_page);
  } catch (err) {
    feedbackError.value = err.message || 'Erro ao reenviar DPS.';
    await loadEmissions(meta.current_page);
  } finally {
    busyId.value = null;
  }
}

function openCancelModal(item) {
  clearFeedback();
  cancelTarget.value = item;
  cancelForm.c_motivo = 2;
  cancelForm.x_motivo = '';
}

function closeCancelModal() {
  cancelTarget.value = null;
}

async function confirmCancel() {
  if (!cancelTarget.value) return;
  clearFeedback();
  cancelling.value = true;
  try {
    const res = await api.adminCancelNfse(cancelTarget.value.id, {
      c_motivo: cancelForm.c_motivo,
      x_motivo: cancelForm.x_motivo,
    });
    feedbackSuccess.value = `NFS-e #${res.data.numero_dps} cancelada com sucesso.`;
    cancelTarget.value = null;
    await loadEmissions(meta.current_page);
  } catch (err) {
    feedbackError.value = err.message || 'Erro ao cancelar NFS-e.';
  } finally {
    cancelling.value = false;
  }
}

async function openXmlModal(item) {
  clearFeedback();
  try {
    const res = await api.adminGetNfse(item.id);
    xmlTarget.value = res.data || item;
  } catch {
    xmlTarget.value = item;
  }
  xmlTab.value = xmlTarget.value.nfse_xml ? 'nfse' : xmlTarget.value.dps_xml ? 'dps' : 'retorno';
  copied.value = false;
}

async function queryMunicipalParams() {
  clearFeedback();
  checkingParams.value = true;
  paramsResult.value = null;
  try {
    const res = await api.adminGetNfseParametros(form.servico_codigo_trib_nac, {
      competencia: form.d_compet ? `${form.d_compet.slice(0, 7)}-01` : undefined,
    });
    paramsResult.value = res.data;
  } catch (err) {
    feedbackError.value = err.message || 'Erro ao consultar parâmetros municipais de Indaiatuba.';
  } finally {
    checkingParams.value = false;
  }
}

async function copyActiveContent() {
  if (!activeXmlContent.value || typeof navigator === 'undefined' || !navigator.clipboard) return;
  await navigator.clipboard.writeText(activeXmlContent.value);
  copied.value = true;
  setTimeout(() => {
    copied.value = false;
  }, 1800);
}

// ==================== CLIENT PICKER & CRUD ====================

async function fetchPickerClients(query) {
  try {
    const res = await api.adminListNfseClientes({ q: query || undefined, per_page: 8 });
    pickerResults.value = res.data || [];
    pickerOpen.value = pickerResults.value.length > 0;
  } catch {
    pickerResults.value = [];
    pickerOpen.value = false;
  }
}

function onPickerFocus() {
  fetchPickerClients(pickerQuery.value.trim());
}

function onPickerBlur() {
  setTimeout(() => {
    pickerOpen.value = false;
  }, 150);
}

function onPickerInput() {
  clearTimeout(pickerTimer);
  pickerTimer = setTimeout(() => {
    fetchPickerClients(pickerQuery.value.trim());
  }, 200);
}

function applyClientToForm(client) {
  selectedClient.value = client;
  form.cliente_id = client.id;
  form.tomador_documento = client.documento || '';
  form.tomador_nome = client.nome || '';
  form.tomador_email = client.email || '';
  pickerQuery.value = `${client.nome} (${client.documento})`;
  pickerOpen.value = false;
  saveRecipientAsClient.value = false;
}

function clearSelectedClient() {
  selectedClient.value = null;
  form.cliente_id = null;
  pickerQuery.value = '';
  pickerOpen.value = false;
}

async function loadClients(page = clientsMeta.current_page) {
  loadingClients.value = true;
  try {
    const res = await api.adminListNfseClientes({
      page,
      per_page: clientsMeta.per_page,
      q: clientsSearch.value.trim() || undefined,
    });
    clients.value = res.data || [];
    if (res.meta) {
      clientsMeta.current_page = res.meta.current_page;
      clientsMeta.per_page = res.meta.per_page;
      clientsMeta.total = res.meta.total;
      clientsMeta.last_page = res.meta.last_page;
    }
  } catch (err) {
    feedbackError.value = err.message || 'Erro ao carregar clientes.';
  } finally {
    loadingClients.value = false;
  }
}

function switchToClientes() {
  activeSection.value = 'clientes';
  loadClients(1);
}

function onClientsSearchInput() {
  clearTimeout(clientsSearchTimer);
  clientsSearchTimer = setTimeout(() => {
    loadClients(1);
  }, 220);
}

function startEmissionForClient(client) {
  applyClientToForm(client);
  activeSection.value = 'emissoes';
  showForm.value = true;
}

function resetClientForm() {
  editingClientId.value = null;
  clientForm.documento = '';
  clientForm.nome = '';
  clientForm.email = '';
  clientForm.telefone = '';
  clientForm.inscricao_municipal = '';
  clientForm.cep = '';
  clientForm.logradouro = '';
  clientForm.numero = '';
  clientForm.complemento = '';
  clientForm.bairro = '';
  clientForm.cidade = '';
  clientForm.uf = '';
  clientForm.codigo_municipio_ibge = '';
  clientForm.observacoes = '';
}

function openClientModal(client = null) {
  clearFeedback();
  resetClientForm();
  if (client) {
    editingClientId.value = client.id;
    clientForm.documento = client.documento || '';
    clientForm.nome = client.nome || '';
    clientForm.email = client.email || '';
    clientForm.telefone = client.telefone || '';
    clientForm.inscricao_municipal = client.inscricao_municipal || '';
    clientForm.cep = client.cep || '';
    clientForm.logradouro = client.logradouro || '';
    clientForm.numero = client.numero || '';
    clientForm.complemento = client.complemento || '';
    clientForm.bairro = client.bairro || '';
    clientForm.cidade = client.cidade || '';
    clientForm.uf = client.uf || '';
    clientForm.codigo_municipio_ibge = client.codigo_municipio_ibge || '';
    clientForm.observacoes = client.observacoes || '';
  }
  clientModalOpen.value = true;
}

function closeClientModal() {
  clientModalOpen.value = false;
}

async function saveClient() {
  clearFeedback();
  savingClient.value = true;
  try {
    const payload = {
      documento: clientForm.documento,
      nome: clientForm.nome,
      email: clientForm.email || undefined,
      telefone: clientForm.telefone || undefined,
      inscricao_municipal: clientForm.inscricao_municipal || undefined,
      cep: clientForm.cep || undefined,
      logradouro: clientForm.logradouro || undefined,
      numero: clientForm.numero || undefined,
      complemento: clientForm.complemento || undefined,
      bairro: clientForm.bairro || undefined,
      cidade: clientForm.cidade || undefined,
      uf: clientForm.uf || undefined,
      codigo_municipio_ibge: clientForm.codigo_municipio_ibge || undefined,
      observacoes: clientForm.observacoes || undefined,
    };

    if (editingClientId.value) {
      await api.adminUpdateNfseCliente(editingClientId.value, payload);
    } else {
      await api.adminCreateNfseCliente(payload);
    }

    clientModalOpen.value = false;
    feedbackSuccess.value = t('nfse_clients_saved');
    await loadClients(clientsMeta.current_page);
  } catch (err) {
    feedbackError.value = err.message || 'Erro ao salvar cliente.';
  } finally {
    savingClient.value = false;
  }
}

async function deleteClient(client) {
  if (typeof window !== 'undefined' && !window.confirm(t('nfse_clients_confirm_delete'))) {
    return;
  }
  clearFeedback();
  try {
    await api.adminDeleteNfseCliente(client.id);
    if (selectedClient.value && Number(selectedClient.value.id) === Number(client.id)) {
      clearSelectedClient();
    }
    feedbackSuccess.value = t('nfse_clients_deleted');
    await loadClients(clientsMeta.current_page);
  } catch (err) {
    feedbackError.value = err.message || 'Erro ao excluir cliente.';
  }
}

// ==================== HELPERS ====================

function canResend(status) {
  return ['reservada', 'enviada', 'erro_transporte', 'rejeitada'].includes(status);
}

function statusLabel(status) {
  return t(`nfse_status_${status}`) || status;
}

function statusClass(status) {
  switch (status) {
    case 'autorizada':
      return 'status-approved';
    case 'cancelada':
    case 'rejeitada':
      return 'nfse-pill-danger';
    case 'erro_transporte':
      return 'nfse-pill-warn';
    default:
      return 'nfse-pill-neutral';
  }
}

function formatCurrency(value) {
  const num = Number(value || 0);
  return num.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function truncate(str, max) {
  const s = String(str || '');
  return s.length > max ? `${s.slice(0, max)}…` : s;
}

function formatJson(obj) {
  try {
    return JSON.stringify(obj, null, 2);
  } catch {
    return String(obj);
  }
}

onMounted(() => {
  loadEmissions(1);
  loadClients(1);
});
</script>

<style scoped>
.nfse-section-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}

.nfse-env-bar {
  margin-bottom: 18px;
  padding: 16px 20px;
}

.nfse-env-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}

.mono-meta,
.mono-faint {
  font-family: var(--font-mono);
  font-size: 0.76rem;
  color: var(--text-faint);
}

.mono-strong {
  font-family: var(--font-mono);
  font-size: 0.84rem;
  font-weight: 600;
  color: var(--text);
}

.nfse-section-title {
  font-size: 1.05rem;
  font-weight: 700;
  margin-bottom: 16px;
}

.nfse-client-picker {
  position: relative;
  margin-bottom: 18px;
  padding: 14px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--bg);
}

.nfse-client-picker label {
  display: block;
  font-size: 0.82rem;
  font-weight: 600;
  margin-bottom: 6px;
  color: var(--text-muted);
}

.nfse-picker-row {
  display: flex;
  gap: 8px;
  align-items: center;
}

.nfse-picker-input-wrap {
  position: relative;
  flex: 1;
  display: flex;
  align-items: center;
}

.nfse-picker-icon {
  position: absolute;
  left: 14px;
  font-size: 0.85rem;
  color: var(--text-faint);
  pointer-events: none;
}

.nfse-picker-input-wrap input {
  width: 100%;
  padding-left: 38px;
}

.nfse-selected-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 8px;
  font-size: 0.82rem;
  color: var(--text);
}

.nfse-picker-dropdown {
  position: absolute;
  left: 14px;
  right: 14px;
  top: calc(100% - 4px);
  z-index: 30;
  list-style: none;
  margin: 0;
  padding: 6px;
  background: var(--surface, var(--bg));
  border: 1px solid var(--border);
  border-radius: 10px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.16);
  max-height: 240px;
  overflow-y: auto;
}

.nfse-picker-item {
  padding: 8px 10px;
  border-radius: 8px;
  cursor: pointer;
}

.nfse-picker-item:hover {
  background: var(--bg);
}

.nfse-form-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
}

.nfse-table-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.nfse-filters {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.nfse-filters select,
.nfse-search-input {
  padding: 6px 10px;
  border-radius: 8px;
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text);
  font-size: 0.82rem;
}

.nfse-search-input {
  min-width: 240px;
}

.nfse-table-wrap {
  overflow-x: auto;
}

.nfse-empty {
  padding: 32px 20px;
  text-align: center;
  color: var(--text-muted);
}

.nfse-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.nfse-pagination {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 10px;
  padding: 14px 20px;
  border-top: 1px solid var(--border);
}

.nfse-pill-homolog {
  background: rgba(234, 179, 8, 0.14);
  color: #b45309;
  border: 1px solid rgba(234, 179, 8, 0.35);
}

[data-theme='dark'] .nfse-pill-homolog {
  color: #facc15;
}

.nfse-pill-prod {
  background: rgba(16, 185, 129, 0.14);
  color: #047857;
  border: 1px solid rgba(16, 185, 129, 0.35);
}

[data-theme='dark'] .nfse-pill-prod {
  color: #34d399;
}

.nfse-pill-danger {
  background: rgba(239, 68, 68, 0.14);
  color: #b91c1c;
  border: 1px solid rgba(239, 68, 68, 0.3);
}

[data-theme='dark'] .nfse-pill-danger {
  color: #f87171;
}

.nfse-pill-warn {
  background: rgba(245, 158, 11, 0.14);
  color: #b45309;
  border: 1px solid rgba(245, 158, 11, 0.3);
}

[data-theme='dark'] .nfse-pill-warn {
  color: #fbbf24;
}

.nfse-pill-neutral {
  background: var(--bg);
  color: var(--text-muted);
  border: 1px solid var(--border);
}

.nfse-params-box {
  padding: 12px 14px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--bg);
}

.nfse-code-pre {
  font-family: var(--font-mono);
  font-size: 0.76rem;
  line-height: 1.5;
  background: var(--bg);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 14px;
  overflow: auto;
  max-height: 240px;
  white-space: pre-wrap;
  word-break: break-word;
}

.nfse-code-tall {
  max-height: 460px;
}

.nfse-modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  z-index: 60;
}

.nfse-modal {
  width: 100%;
  max-width: 520px;
  max-height: 90vh;
  overflow-y: auto;
}

.nfse-modal-wide {
  max-width: 820px;
}

.nfse-modal-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 16px;
}

.nfse-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 12px;
}
</style>
