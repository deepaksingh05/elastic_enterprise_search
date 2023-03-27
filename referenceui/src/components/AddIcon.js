import React from "react";

export default class AddIcon extends React.Component {
  render() {
    let useTag = '';
    const result = this.props.result;
    if (result.hasOwnProperty('type')) {
      if (result.type.raw === 'article') {
        useTag = '<use xlink:href="/themes/custom/particle/dist/app-drupal/assets/spritemap.svg?cacheBuster=#sprite-news"/>';
      }

      if (result.type.raw === 'event' && result.hasOwnProperty('field_is_event_online')) {

        if (result.field_is_event_online.raw === "0") {
          useTag = '<use xlink:href="/themes/custom/particle/dist/app-drupal/assets/spritemap.svg?cacheBuster=#sprite-in-person" />';
        } else {
          useTag = '<use xlink:href="/themes/custom/particle/dist/app-drupal/assets/spritemap.svg?cacheBuster=#sprite-online-meeting"/>';
        }
      }
    }
    return (
      <div className="svgicon-default">
        <svg viewBox="0 0 20 20" dangerouslySetInnerHTML={{ __html: useTag }} />
      </div>
    )
  }
}
