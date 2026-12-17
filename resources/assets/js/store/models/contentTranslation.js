export class ContentTranslation {
  constructor (
    {
      description = '',
      id = null,
      lang = '',
      title = '',
      stages = [],
      webUrl = ''
    }
  ) {
    this.description = description
    this.id = id
    this.stages = createStages(stages)
    this.lang = lang
    this.title = title
    this.webUrl = webUrl
  }
}

const createStages = (stages) => {
  return {
    before: stages.before || [],
    during: stages.during || [],
    after: stages.after || [],
    assess_and_plan: stages.assess_and_plan || [],
    mitigate_risk: stages.mitigate_risk || [],
    prepare_to_respond: stages.prepare_to_respond || []
  }
}
