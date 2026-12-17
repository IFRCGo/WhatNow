<template>
  <b-col>
    <div class="d-flex justify-content-between align-items-end">
      <div>
        <div class="d-flex align-items-center">
          <h4 class="key-message-title">
            {{ $t(`content.edit_whatnow.${instructionName}`) }}
          </h4>
          <div class="mx-5 tooltip-container">
            <span
              class="more-info-icon"
              @mouseover="activeTooltip = 'stage'"
              @mouseleave="activeTooltip = null"
              >
              <fa :icon="['fas', 'info-circle']" />
            </span>
            <div v-if="activeTooltip === 'stage'" class="custom-tooltip">
              {{ $t(`content.edit_whatnow.${instructionName}_extra`) }}
            </div>
          </div>
        </div>
        <div v-if="$t(`content.edit_whatnow.${instructionName}_subt`)">
          <h6>
            {{ $t(`content.edit_whatnow.${instructionName}_subt`) }}
          </h6>
        </div>

        <b-collapse id="more">
          <p>
            {{ $t(`content.edit_whatnow.${instructionName}_extra`) }}
          </p>
        </b-collapse>
      </div>
      <div v-if="!this.disabled && canEdit" class="d-flex flex-column align-items-end">
        <div class="d-flex align-items-center mb-2">
          <span class="message-limit-counter mr-3" :class="{ 'text-danger': isOverPublishedLimit || isMaxKeyMessagesReached }">
            <template v-if="hasExcessMessages || publishedKeyMessagesCount !== keyMessages.length">
              {{ $t('content.edit_whatnow.published_counter', { published: publishedKeyMessagesCount, max: maxKeyMessages, total: keyMessages.length }) }}
            </template>
            <template v-else>
              {{ keyMessages.length }} / {{ maxKeyMessages }}
            </template>
          </span>
          <b-button size="sm" variant="outline-primary" @click="addKeyMessage" :disabled="isMaxKeyMessagesReached" class="btn">
            {{ $t('content.edit_whatnow.add_key_message') }}
          </b-button>
        </div>
        <small v-if="hasExcessMessages && isMaxPublishedReached" class="text-danger mb-2">
          {{ $t('content.edit_whatnow.max_published_key_messages_reached') }}
        </small>
        <small v-else-if="isMaxKeyMessagesReached" class="text-danger mb-2">
          {{ $t('content.edit_whatnow.max_key_messages_reached') }}
        </small>
      </div>
    </div>
    <b-card
      :class="`mb-3 key-message-card key-message-card-${instructionName} bg-grey`">
      <b-alert
        v-if="hasExcessMessages"
        show
        :variant="isOverPublishedLimit ? 'danger' : 'info'"
        class="mb-3"
      >
        {{ $t('content.edit_whatnow.migrated_messages_banner', { total: keyMessages.length, max: maxKeyMessages, selected: publishedKeyMessagesCount }) }}
      </b-alert>
      <!-- We have to use n in x here as you cannot directly mutate an object in a v-model -->
      <transition-group
        v-for="(message, index) in keyMessages"
        :key="`message-${index}`"
        name="fade-slide"
        tag="ol"
        :class="['pt-4', 'whatnow-instruction-list', { 'whatnow-instruction-list--unpublished': !message.published }]"
      >
        <div class="mb-5" :key="`title-${index}`">
          <div class="mb-3 d-flex align-items-center justify-content-between flex-wrap">
            <div class="d-flex align-items-center">
              <label class="key-message-label mb-0" :for="`${instructionName}-title-${index}`">
                {{ $t('content.edit_whatnow.key_message_label') }}
              </label>
              <b-badge
                :variant="message.published ? 'success' : 'secondary'"
                class="ml-3"
              >
                {{ $t(message.published ? 'content.edit_whatnow.message_published_badge' : 'content.edit_whatnow.message_unpublished_badge') }}
              </b-badge>
              <div class="mx-4 tooltip-container">
                <span
                  class="more-info-icon"
                  @mouseover="activeTooltip = `safety-${index}`"
                  @mouseleave="activeTooltip = null"
                  >
                  <fa :icon="['fas', 'info-circle']"/>
                </span>
                <div v-if="activeTooltip === `safety-${index}`" class="custom-tooltip">
                  {{ $t(`content.edit_whatnow.safety_tool`) }}
                </div>
              </div>
            </div>
            <div class="d-flex align-items-center">
              <b-form-checkbox
                v-if="!disabled"
                switch
                size="sm"
                :id="`${instructionName}-publish-${index}`"
                v-model="message.published"
                :disabled="!canEdit || (!message.published && isMaxPublishedReached)"
                @change="onPublishToggle(message)"
                class="mr-3 mb-0 publish-toggle-control"
              >
                {{ $t('content.edit_whatnow.publish_message_toggle') }}
              </b-form-checkbox>
              <b-button v-if="canEdit" class="btn-delete-key-message" variant="light" @click="deleteKeyMessage(message.key)">
                <i class="fas fa-trash"></i>
              </b-button>
            </div>
          </div>
          <b-form-input class="key-message-input" type="text" :id="`${instructionName}-title-${index}`"
            :name="`${instructionName}-title-${index}`" v-model="message.title" :placeholder="'Title of key message'"
            :disabled="!canEdit" @change="instructionChange" />
        </div>
        <div class="d-flex justify-content-between mb-3" :key="`add-supporting-message-${index}`">
          <div class="d-flex justify-content-start mb-3">
            <label class="supporting-message-label">
              {{ $t('content.edit_whatnow.supporting_message_label') }}
            </label>
            <div class="mx-5 tooltip-container">
                <span
                  class="more-info-icon"
                  @mouseover="activeTooltip = `supporting-${index}`"
                  @mouseleave="activeTooltip = null"
                >
                  <fa :icon="['fas', 'info-circle']"/>
                </span>
              <div v-if="activeTooltip === `supporting-${index}`" class="custom-tooltip">
                {{ $t(`content.edit_whatnow.supporting_tool`) }}
              </div>
            </div>
          </div>
          <div class="d-flex flex-column align-items-end">
            <div class="d-flex align-items-center mb-2">
              <span class="message-limit-counter mr-3" :class="{ 'text-danger': isMaxSupportingMessagesReached(index) }">
                {{ message.supportingMessages.length }} / {{ maxSupportingMessages }}
              </span>
              <b-button size="sm" variant="outline-primary" @click="addSupportingMessage(index)" :disabled="isMaxSupportingMessagesReached(index)" class="btn">
                {{ $t('content.edit_whatnow.add_supporting_message') }}
              </b-button>
            </div>
            <small v-if="isMaxSupportingMessagesReached(index)" class="text-danger mb-2">
              {{ $t('content.edit_whatnow.max_supporting_messages_reached') }}
            </small>
          </div>
        </div>
        <li v-for="(instruction, n) in message.supportingMessages" class="mb-4"
          :key="`${instructionName}-${instruction.key}`">

          <b-input-group class="supportin-message-input-container">
            <b-form-input class="supporting-message-input" type="text" :id="`${instructionName}-${n}`" :name="`${instructionName}-${n}`"
              v-model="instruction.message" :placeholder="$t('content.edit_whatnow.content_placeholder')"
              @change="instructionChange" :disabled="!canEdit" />
              <b-button class="btn-delete-item" variant="light" @click="deleteSupportingMessage(instruction.key, message.key)">
                <i class="fas fa-trash"></i>
              </b-button>
          </b-input-group>
        </li>
      </transition-group>
    </b-card>

    <b-button variant="outline-primary" size="sm" @click="openKeyMessagePreviewer" class="btn-download btn mb-2">
    {{ $t('common.preview') }}
      <font-awesome-icon class="ml-2" :icon="['fas', 'image']" />
    </b-button>

    <!-- preview -->
    <b-modal size="xl"  ref="keyMessagePreviewer" :hide-footer="true" id="pre-image" centered :hide-header="true">
      <whatnowPreviewer
        :eventType="eventType"
        :keyMessage="publishedInstructions"
        :stageName="instructionName"
        :title="title"
        :description="description"
        :selectedSoc="selectedSoc"
        :selectedLanguage="selectedLanguage"
        :contributors="selectedSoc.translations[selectedLanguage].contributors"
      />
    </b-modal>
  </b-col>
</template>
<script>
import WhatnowPreviewer from './whatnowPreviewer'
import { mapGetters } from 'vuex'
import * as permissionsList from '../../store/permissions'

export default {
  props: ['disabled', 'instructions', 'instructionName', 'instructionId', 'langCode', 'title', 'description', 'eventType', 'selectedSoc', 'selectedLanguage'],
  components: {
    WhatnowPreviewer
  },
  data() {
    return {
      instructionsCopy: [],
      permissions: permissionsList,
      keyMessages: [],
      activeTooltip: null,
      maxKeyMessages: 10,
      maxSupportingMessages: 5
    }
  },
  mounted() {
    this.keyMessages = this.instructions.map(instruction => {
      const { content = [], title, published } = instruction;
      const supportingMessages = content.map((message) => {
        return ({
          message,
          key: Math.random().toString(36).substr(2, 10)
        })
      });
      return {
        title,
        published: published !== undefined ? Boolean(published) : true,
        supportingMessages,
        key: Math.random().toString(36).substr(2, 10)
      }
    })
  },
  methods: {
    addKeyMessage() {
      if (this.isMaxKeyMessagesReached) {
        if (this.$noty) {
          this.$noty.error(this.$t('content.edit_whatnow.max_key_messages_reached'))
        }
        return
      }
      this.keyMessages.push({
        title: '',
        published: !this.isMaxPublishedReached,
        supportingMessages: [],
        key: Math.random().toString(36).substr(2, 10)
      });
      this.instructionChange();
    },
    onPublishToggle(message) {
      if (this.publishedKeyMessagesCount > this.maxKeyMessages) {
        message.published = false
        if (this.$noty) {
          this.$noty.error(this.$t('content.edit_whatnow.max_published_key_messages_reached'))
        }
        return
      }
      this.instructionChange()
    },
    addSupportingMessage(index) {
      if (this.isMaxSupportingMessagesReached(index)) {
        if (this.$noty) {
          this.$noty.error(this.$t('content.edit_whatnow.max_supporting_messages_reached'))
        }
        return
      }
      this.keyMessages[index].supportingMessages.push({
        message: '',
        key: Math.random().toString(36).substr(2, 10)
      })
      this.instructionChange();
    },
    isMaxSupportingMessagesReached(index) {
      const msg = this.keyMessages[index]
      return !!(msg && msg.supportingMessages.length >= this.maxSupportingMessages)
    },
    instructionChange() {
      this.$emit('instructionUpdate', {
        instructionName: this.instructionName,
        instructions: this.keyMessages.map((keyMessage) => ({
          title: keyMessage.title,
          published: Boolean(keyMessage.published),
          content: keyMessage.supportingMessages.map((supportingMessage) => supportingMessage.message)
        })),
      })
    },
    deleteKeyMessage(key) {
      this.keyMessages = this.keyMessages.filter(message => message.key !== key);
      this.instructionChange();
    },
    deleteSupportingMessage(key, messageKey) {
      const currentMessage = this.keyMessages.find(message => message.key === messageKey);

      if (currentMessage) {
        currentMessage.supportingMessages = currentMessage.supportingMessages.filter(supportingMessage => supportingMessage.key !== key);
        this.$set(this.keyMessages, this.keyMessages.indexOf(currentMessage), currentMessage);
        this.instructionChange();
      }
    },
    openKeyMessagePreviewer() {
      this.$refs.keyMessagePreviewer.show()
    },
  },
  computed: {
    canEdit() {
      return this.can(this.user, permissionsList.CONTENT_EDIT);
    },
    publishedKeyMessagesCount() {
      return this.keyMessages.filter(message => message.published !== false).length;
    },
    hasExcessMessages() {
      return this.keyMessages.length > this.maxKeyMessages;
    },
    isMaxKeyMessagesReached() {
      return this.keyMessages.length >= this.maxKeyMessages;
    },
    isMaxPublishedReached() {
      return this.publishedKeyMessagesCount >= this.maxKeyMessages;
    },
    isOverPublishedLimit() {
      return this.publishedKeyMessagesCount > this.maxKeyMessages;
    },
    publishedInstructions() {
      return this.keyMessages
        .filter(message => message.published !== false)
        .map(message => ({
          title: message.title,
          published: true,
          content: message.supportingMessages.map(supportingMessage => supportingMessage.message)
        }));
    },
    ...mapGetters({
      user: 'auth/user'
    })
  }
}
</script>

<style scoped lang="scss">
@import '../../../sass/variables.scss';

.key-message-title {
  font-size: 20px;
  font-weight: 600;
  color: $text-dark;
  margin-bottom: 3px;
}

.key-message-subtitle {
  font-size: 14px;
  font-weight: normal;
  color: #000000;
}

.more-info-icon {
  font-size: 12px;
  color: $text-color;
}

.key-message-label {
  font-size: 16px;
  font-weight: 500;
  font-stretch: normal;
  font-style: normal;
  color: $text-dark;
}

.key-message-input {
  border-radius: 6px;
  background-color: $bg-input-light;
  height: 36px;
  font-size: 11px;
  border: none;
  outline: none;
}

.supportin-message-input-container {
  position: relative;

  .btn-delete-item {
    width: 24px;
    height: 24px;
    position: absolute;
    right: 3px;
    top: 2px;
    padding: 0;
    border: none;
    background-color: transparent;
    color: $grey;
    z-index: 1;
  }
}

.btn-delete-key-message {
  width: 24px;
  height: 24px;
  padding: 0;
  border: none;
  background-color: transparent;
  color: $grey;
}

.supporting-message-label {
  font-size: 13px;
  font-weight: 500;
  color: $text-dark;
}

.supporting-message-input {
  height: 28px;
  border-radius: 6px;
  background-color: $bg-input-light;
  font-size: 9px;
  border: none;
  outline: none;
}

.key-message-card {
  min-height: 36px;
  border-left: 24px solid $hazard-default;
  border-radius: 8px;
  background-color: $cad-solid-bg-2;
  padding: 18px 13px 23px 21px;

  &-before {
    border-color: $before;
  }

  &-during {
    border-color: $during;
  }

  &-after {
    border-color: $after;
  }

  &-immediate {
    border-color: $immediate;
  }

  &-warning {
    border-color: $warning;
  }

  &-anticipated {
    border-color: $anticipated;
  }

  &-mitigate_risk,
  &-mitigate_risks {
    border-color: $mitigate_risks;
  }

  &-assess_and_plan {
    border-color: $assess_and_plan;
  }

  &-prepare_to_respond {
    border-color: $prepare_to_respond;
  }

  &-recover {
    border-color: $recover;
  }

  .hazard-card-download-container {
    color: $grey;

    .hazard-card-download-container-icon {
      width: 13px;
      height: 13px;
      object-fit: contain;
    }

    .hazard-card-download-container-button {
      color: $grey;
      padding: 0;
      border: none;
    }
  }

  h5 {
    letter-spacing: 1.2px;
  }

  ol {
    list-style-position: inside;
    margin: 0;
    padding: 0;

    li {
      border-bottom: $border-separator;
    }
  }
}

.tooltip-container {
  position: relative;
  display: inline-block;
  width: 10rem;
}

.custom-tooltip {
  position: absolute;
  bottom: 120%;
  left: 50%;
  transform: translateX(-50%);
  background-color: #E6E6E6;
  color: black;
  padding: 6px 10px;
  font-size: 12px;
  border-radius: 5px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.2s ease-in-out;
  width: 10rem;
  max-width: 10rem;
  white-space: normal;
  word-wrap: break-word;
}


.tooltip-container:hover .custom-tooltip {
  opacity: 1;
  visibility: visible;
}

.whatnow-instruction-list--unpublished {
  opacity: 0.72;
  border-left: 3px dashed #9e9e9e;
  padding-left: 14px !important;
  margin-bottom: 16px !important;
}

.publish-toggle-control {
  font-size: 13px;
  font-weight: 500;
  color: $text-dark;
}

</style>
