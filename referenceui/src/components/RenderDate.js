import React from "react";
export default class RenderDate extends React.Component {

  render() {
    let result = this.props.result;
    const type = result.type.raw;
    const month = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    let date = null;
    let formatted = '';
    let location = '';

    const types = ["article", "blog_post", "story"];

    if (types.includes(type)) {
      if (result.hasOwnProperty('created')) {
        date = new Date(parseInt(result.created.raw) * 1000);
      }
    } else if (type === 'event') {
      if (result.hasOwnProperty('field_event_date')) {
        let event_date = result.field_event_date.raw.split(',');
        date = new Date(Date.parse(event_date[0]));
      }
    }

    if (date) {
      formatted = month[date.getMonth()] + ' ' + date.getDate() + ', ' + date.getFullYear();
    }

    if (result.hasOwnProperty('field_is_event_online')) {
      if (result.field_is_event_online.raw !== 'undefined' && !parseInt(result.field_is_event_online.raw)) {
        if (result.field_event_location.snippet) {
          let loc = result.field_event_location.raw.split(",");
          location = loc[2] + ", " + loc[1];
        }
      }
    }

    return (
      <div>
        <span className="card__date">{formatted}</span>
        <br />
        <div className="card__location">
          <span className="card__location-text">{location}</span>
        </div>
      </div>
    )
  }
}