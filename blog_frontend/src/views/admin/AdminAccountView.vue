<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Minha Conta</h1>
        <p>Atualize seu nome, e-mail de acesso e senha do painel administrativo.</p>
      </div>
    </div>

    <div class="contact-grid" style="grid-template-columns: 1fr 1fr">
      <!-- Profile (Name & Email) -->
      <div class="card-surface">
        <h2 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 18px">
          <i class="fas fa-user-cog"></i> Dados de Acesso
        </h2>

        <div v-if="profileSuccess" class="alert alert-success">
          <i class="fas fa-check-circle"></i>
          <span>{{ profileSuccess }}</span>
        </div>

        <div v-if="profileError" class="alert alert-error">
          <i class="fas fa-exclamation-circle"></i>
          <span>{{ profileError }}</span>
        </div>

        <form class="form-grid" @submit.prevent="saveProfile">
          <div class="form-group">
            <label for="acc-name">Nome *</label>
            <input id="acc-name" v-model="profileForm.name" type="text" required />
            <span v-if="profileErrors.name" class="error-message">{{ profileErrors.name }}</span>
          </div>

          <div class="form-group">
            <label for="acc-email">E-mail *</label>
            <input id="acc-email" v-model="profileForm.email" type="email" required />
            <span v-if="profileErrors.email" class="error-message">{{ profileErrors.email }}</span>
          </div>

          <div v-if="isEmailChanged" class="form-group">
            <label for="acc-profile-pass">Senha atual (obrigatória para trocar o e-mail) *</label>
            <input
              id="acc-profile-pass"
              v-model="profileForm.current_password"
              type="password"
              required
              placeholder="Digite sua senha atual"
            />
            <span v-if="profileErrors.current_password" class="error-message">
              {{ profileErrors.current_password }}
            </span>
          </div>

          <div>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="savingProfile">
              <i class="fas fa-save"></i>
              <span>{{ savingProfile ? 'Salvando...' : 'Salvar Dados' }}</span>
            </button>
          </div>
        </form>
      </div>

      <!-- Password -->
      <div class="card-surface">
        <h2 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 18px">
          <i class="fas fa-lock"></i> Alterar Senha
        </h2>

        <div v-if="passSuccess" class="alert alert-success">
          <i class="fas fa-check-circle"></i>
          <span>{{ passSuccess }}</span>
        </div>

        <div v-if="passError" class="alert alert-error">
          <i class="fas fa-exclamation-circle"></i>
          <span>{{ passError }}</span>
        </div>

        <form class="form-grid" @submit.prevent="savePassword">
          <div class="form-group">
            <label for="acc-cur-pass">Senha atual *</label>
            <input id="acc-cur-pass" v-model="passForm.current_password" type="password" required />
            <span v-if="passErrors.current_password" class="error-message">
              {{ passErrors.current_password }}
            </span>
          </div>

          <div class="form-group">
            <label for="acc-new-pass">Nova senha (mínimo 8 caracteres) *</label>
            <input
              id="acc-new-pass"
              v-model="passForm.new_password"
              type="password"
              minlength="8"
              required
            />
            <span v-if="passErrors.new_password" class="error-message">
              {{ passErrors.new_password }}
            </span>
          </div>

          <div class="form-group">
            <label for="acc-confirm-pass">Confirmar nova senha *</label>
            <input
              id="acc-confirm-pass"
              v-model="passForm.new_password_confirmation"
              type="password"
              minlength="8"
              required
            />
            <span v-if="passErrors.new_password_confirmation" class="error-message">
              {{ passErrors.new_password_confirmation }}
            </span>
          </div>

          <div>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="savingPass">
              <i class="fas fa-key"></i>
              <span>{{ savingPass ? 'Atualizando...' : 'Atualizar Senha' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { api } from '../../services/api';
import { authState, updateStoredUser } from '../../composables/auth';

const profileForm = reactive({
  name: authState.user?.name || '',
  email: authState.user?.email || '',
  current_password: '',
});

const savingProfile = ref(false);
const profileSuccess = ref('');
const profileError = ref('');
const profileErrors = ref({});

const isEmailChanged = computed(
  () => profileForm.email.trim().toLowerCase() !== (authState.user?.email || '').trim().toLowerCase()
);

const passForm = reactive({
  current_password: '',
  new_password: '',
  new_password_confirmation: '',
});

const savingPass = ref(false);
const passSuccess = ref('');
const passError = ref('');
const passErrors = ref({});

async function saveProfile() {
  savingProfile.value = true;
  profileSuccess.value = '';
  profileError.value = '';
  profileErrors.value = {};
  try {
    const res = await api.updateProfile({
      name: profileForm.name,
      email: profileForm.email,
      current_password: profileForm.current_password || undefined,
    });
    if (res.user) {
      updateStoredUser(res.user);
      profileForm.name = res.user.name;
      profileForm.email = res.user.email;
    }
    profileForm.current_password = '';
    profileSuccess.value = 'Dados atualizados com sucesso!';
  } catch (err) {
    if (err.errors && Object.keys(err.errors).length) {
      profileErrors.value = err.errors;
    } else {
      profileError.value = err.message || 'Erro ao atualizar dados.';
    }
  } finally {
    savingProfile.value = false;
  }
}

async function savePassword() {
  savingPass.value = true;
  passSuccess.value = '';
  passError.value = '';
  passErrors.value = {};
  try {
    await api.updatePassword({ ...passForm });
    passForm.current_password = '';
    passForm.new_password = '';
    passForm.new_password_confirmation = '';
    passSuccess.value = 'Senha alterada com sucesso!';
  } catch (err) {
    if (err.errors && Object.keys(err.errors).length) {
      passErrors.value = err.errors;
    } else {
      passError.value = err.message || 'Erro ao alterar senha.';
    }
  } finally {
    savingPass.value = false;
  }
}

onMounted(async () => {
  try {
    const res = await api.me();
    if (res.user) {
      updateStoredUser(res.user);
      profileForm.name = res.user.name;
      profileForm.email = res.user.email;
    }
  } catch {
    // keep cached user
  }
});
</script>
