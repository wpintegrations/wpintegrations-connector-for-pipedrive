import { useEffect, useState } from 'react'
import { Form, InputNumber, Input, Button, Divider, App as AntApp } from 'antd'
import { ApiOutlined, CheckCircleFilled, ArrowRightOutlined } from '@ant-design/icons'
import { api } from '../api'
import BrandLoader from '../components/BrandLoader'

// What the separate Pro plugin offers, as the readme lists it.
const PRO_FEATURES = [
  'Deals in the pipeline and stage you choose, with a value and currency',
  'Your Pipedrive custom fields on persons, organizations, leads and deals',
  'The owner, lead labels and lead value set from the form',
  'Smart values — page URL, submission time, the logged-in user, site details — and fixed values',
  'Conditions — send only when the answers match',
  'A delivery queue that retries a failed send on its own, and Resend in the log'
]

export default function Settings({ meta, onChanged }) {
  const { message } = AntApp.useApp()
  const [form] = Form.useForm()
  const [saving, setSaving] = useState(false)
  const [testing, setTesting] = useState(null) // action key under test
  // The page waits on the payload, so the form takes it as initial values:
  // setFieldsValue would land on an unmounted form and be dropped.
  const [initial, setInitial] = useState(null)
  const [ready, setReady] = useState(false)

  useEffect(() => {
    api
      .get('/settings')
      .then(setInitial)
      .catch(e => message.error(e.message))
      .finally(() => setReady(true))
  }, [message])

  const save = async values => {
    setSaving(true)
    try {
      const saved = await api.post('/settings', values)
      form.setFieldsValue(saved)
      message.success('Settings saved.')
      onChanged?.()
    } catch (e) {
      message.error(e.message)
    } finally {
      setSaving(false)
    }
  }

  // Tests the stored key, so unsaved edits are saved first.
  const testConnection = async actionKey => {
    setTesting(actionKey)
    try {
      if (form.isFieldsTouched()) {
        const saved = await api.post('/settings', form.getFieldsValue())
        form.setFieldsValue(saved)
        onChanged?.()
      }
      const { message: text } = await api.post('/connection/test', { action_key: actionKey })
      message.success(text)
    } catch (e) {
      message.error(e.message)
    } finally {
      setTesting(null)
    }
  }

  const actionsWithGlobals = meta.actions.filter(a => a.global_fields?.length)

  if (!ready) {
    return <BrandLoader />
  }

  return (
    <div style={{ maxWidth: 560 }}>
      <Form form={form} layout="vertical" initialValues={initial || undefined} onFinish={save}>
        {actionsWithGlobals.map(action => (
          <div key={action.key}>
            <Divider plain>{action.label}</Divider>
            {action.global_fields.map(gf => (
              <Form.Item
                key={gf.key}
                name={['actions', action.key, gf.key]}
                label={gf.label}
                extra={
                  action.key === 'pipedrive' && gf.key === 'api_key' ? (
                    <>
                      Find it in Pipedrive under{' '}
                      <a href="https://app.pipedrive.com/settings/api" target="_blank" rel="noreferrer">
                        Personal preferences → API
                      </a>
                      . It is stored encrypted and only its last characters are shown.
                    </>
                  ) : undefined
                }
              >
                <Input autoComplete="off" spellCheck={false} />
              </Form.Item>
            ))}
            <Button
              icon={<ApiOutlined />}
              loading={testing === action.key}
              onClick={() => testConnection(action.key)}
              style={{ marginBottom: 24 }}
            >
              Test connection
            </Button>
          </div>
        ))}

        <Divider plain>Logs</Divider>
        <Form.Item name="log_retention_days" label="Keep delivery logs for (days)">
          <InputNumber min={1} max={365} />
        </Form.Item>

        <Button type="primary" htmlType="submit" loading={saving}>
          Save settings
        </Button>
      </Form>

      {meta.pro_url && (
        <div className="wpi-pro-card">
          <div className="wpi-pro-card__head">
            <span className="wpi-pro-card__badge">PRO</span>
            <span className="wpi-pro-card__title">Get more out of Pipedrive</span>
          </div>
          <p className="wpi-pro-card__lead">
            Turn form submissions into deals in the right pipeline, fill in your own fields, and never
            lose a lead to a failed send.
          </p>
          <ul className="wpi-pro-card__list">
            {PRO_FEATURES.map(feature => (
              <li key={feature}>
                <CheckCircleFilled className="wpi-pro-card__check" />
                <span>{feature}</span>
              </li>
            ))}
          </ul>
          <div className="wpi-pro-card__foot">
            <a className="wpi-pro-card__cta" href={meta.pro_url} target="_blank" rel="noreferrer">
              Upgrade to Pro <ArrowRightOutlined />
            </a>
          </div>
        </div>
      )}
    </div>
  )
}
